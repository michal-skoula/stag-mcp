#!/usr/bin/env bash
# Applies the standard settings and branch rules to a repository. Safe to run again.
set -euo pipefail

here=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)

usage() {
  cat <<'E'
Usage: setup.sh [owner/repo] [--checks a,b,c] [--dry-run]

Without owner/repo, sets up the repository you are in. That also replaces the
template's README, and writes the branch rules into CONTRIBUTING.md if GitHub
won't enforce them. With owner/repo, only changes settings on GitHub.

  --checks   CI jobs that must pass before a merge.
             Default: lint,test,commits,secrets. Use "" for none.
  --dry-run  Say what would change, and change nothing.

Needs gh and jq, and a token with admin rights on the repository (GH_TOKEN, or
whatever gh is logged in with).
E
}

repo='' checks='lint,test,commits,secrets' dry=false
while (($#)); do
  case $1 in
    --checks) checks=${2?--checks needs a value}; shift 2 ;;
    --dry-run) dry=true; shift ;;
    -h | --help) usage; exit 0 ;;
    -*) echo "Unknown option: $1" >&2; usage >&2; exit 2 ;;
    *) repo=$1; shift ;;
  esac
done

for tool in gh jq; do
  command -v "$tool" >/dev/null || { echo "$tool is not installed." >&2; exit 1; }
done

# The repository this checkout belongs to, if any.
root=$(git rev-parse --show-toplevel 2>/dev/null || true)
origin=$(git remote get-url origin 2>/dev/null || true)
local_repo=$(sed -E 's#^(https://[^/]+/|git@[^:]+:)##; s#\.git$##' <<<"$origin")
repo=${repo:-$local_repo}
[[ $repo == */* ]] || { echo "Which repository? Pass owner/repo." >&2; exit 2; }
is_local=false
[[ -n $root && ${repo,,} == "${local_repo,,}" ]] && is_local=true

err=$(mktemp)
trap 'rm -f "$err"' EXIT

api() { gh api -H 'X-GitHub-Api-Version: 2022-11-28' "$@"; }
same() { jq -en --argjson a "$1" --argjson b "$2" '$a == $b' >/dev/null; }
unchanged() { echo "  ok       $1"; }
# Announce a change, then run the rest of the arguments unless this is a dry run.
change() {
  echo "  change   $1"
  shift
  $dry || "$@"
}

put_json() { api -X "$1" "$2" --input - <<<"$3" >/dev/null; }

echo "$repo"
info=$(api "repos/$repo")
if [[ $(jq -r '.permissions.admin' <<<"$info") != true ]]; then
  echo "This token has no admin rights on $repo." >&2
  exit 1
fi

# --- Merging -----------------------------------------------------------------
want='{"allow_squash_merge":false,"allow_merge_commit":false,"allow_rebase_merge":true,"delete_branch_on_merge":true}'
have=$(jq --argjson want "$want" 'with_entries(select(.key | in($want)))' <<<"$info")
if same "$have" "$want"; then
  unchanged 'rebase merges only, branches deleted after a merge'
else
  change 'rebase merges only, branches deleted after a merge' put_json PATCH "repos/$repo" "$want"
fi

# --- Actions token -----------------------------------------------------------
want='{"default_workflow_permissions":"read","can_approve_pull_request_reviews":false}'
have=$(api "repos/$repo/actions/permissions/workflow")
if same "$have" "$want"; then
  unchanged 'read-only token in Actions'
else
  change 'read-only token in Actions' put_json PUT "repos/$repo/actions/permissions/workflow" "$want"
fi

# --- Dependabot security updates ---------------------------------------------
# Alerts answer 204 when on and 404 when off.
if api "repos/$repo/vulnerability-alerts" >/dev/null 2>&1; then
  unchanged 'Dependabot alerts'
else
  change 'Dependabot alerts' api -X PUT "repos/$repo/vulnerability-alerts" --silent
fi
if [[ $(api "repos/$repo/automated-security-fixes" --jq .enabled 2>/dev/null || true) == true ]]; then
  unchanged 'Dependabot security pull requests'
else
  change 'Dependabot security pull requests' api -X PUT "repos/$repo/automated-security-fixes" --silent
fi

# --- Branch rules ------------------------------------------------------------
# Without checks the rule is dropped, because GitHub refuses an empty one.
want=$(jq --arg checks "$checks" '
  ($checks | split(",") | map(gsub("^\\s+|\\s+$"; "")) | map(select(. != "") | {context: .})) as $list
  | .rules |= map(
      if .type != "required_status_checks" then .
      elif $list == [] then empty
      else .parameters.required_status_checks = $list end)
' "$here/ruleset.json")
name=$(jq -r .name <<<"$want")

# Keep only what we set, so fields GitHub adds don't look like a difference.
comparable() {
  jq -S --argjson want "$want" '
    ($want.rules | map({key: .type, value: (.parameters // {})}) | from_entries) as $params
    | {name, target, enforcement, conditions, bypass_actors}
      + {rules: (.rules | map(.type as $type | {type} + (
          if (.parameters // {}) == {} then {}
          else {parameters: (.parameters
            | with_entries(select(.key | in($params[$type] // {})))
            | if .required_status_checks
              then .required_status_checks |= (map({context}) | sort_by(.context)) else . end)}
          end)) | sort_by(.type))}'
}

# The same rules as prose, for a repository where GitHub won't enforce them.
start='<!-- branch-rules:start -->'
end='<!-- branch-rules:end -->'
write_rules() {
  local file="$root/CONTRIBUTING.md" block rest
  block=$(
    cat <<E
$start
## Branch rules

GitHub doesn't enforce these here, so follow them yourself:

- Never push to \`main\` directly, force-push it or delete it.
- Every change goes through a pull request.
E
    [[ -z $checks ]] || echo "- Merge only when these checks pass: ${checks//,/, }."
    cat <<E
- Merge by rebase, then delete the branch.
$end
E
  )
  touch "$file"
  rest=$(awk -v s="$start" -v e="$end" '$0 == s {skip = 1} !skip {print} $0 == e {skip = 0}' "$file")
  if [[ $rest$'\n\n'$block == "$(cat "$file")" ]]; then
    unchanged 'branch rules in CONTRIBUTING.md'
  else
    change 'branch rules in CONTRIBUTING.md' save "$file" "$rest"$'\n\n'"$block"
  fi
}
save() { printf '%s\n' "$2" >"$1"; }

if rulesets=$(api "repos/$repo/rulesets?includes_parents=false" 2>"$err"); then
  id=$(jq -r --arg name "$name" 'first(.[] | select(.name == $name) | .id) // empty' <<<"$rulesets")
  others=$(jq -r --arg name "$name" '[.[] | select(.name != $name) | .name] | join(", ")' <<<"$rulesets")
  if [[ -z $id ]]; then
    change "branch rules \"$name\"" put_json POST "repos/$repo/rulesets" "$want"
  else
    have=$(api "repos/$repo/rulesets/$id" | comparable)
    if same "$have" "$(comparable <<<"$want")"; then
      unchanged "branch rules \"$name\""
    else
      change "branch rules \"$name\"" put_json PUT "repos/$repo/rulesets/$id" "$want"
    fi
  fi
  [[ -z $others ]] || echo "  note     other rulesets still apply: $others"
elif grep -q 'HTTP 403' "$err" && grep -qi 'upgrade' "$err"; then
  echo "  refused  branch rules: this plan has none for private repositories"
  if $is_local; then
    write_rules
  else
    echo "  note     run this inside a checkout of $repo to add the rules to CONTRIBUTING.md"
  fi
else
  cat "$err" >&2
  exit 1
fi

# --- README ------------------------------------------------------------------
is_template=$(jq -r '.is_template // false' <<<"$info")
if $is_local && [[ $is_template != true ]] && grep -qs '^<!-- repo-template: setup -->' "$root/README.md"; then
  readme=$(cat "$here/README.template.md")
  readme=${readme//'{{NAME}}'/${repo#*/}}
  readme=${readme//'{{REPO}}'/$repo}
  change 'README.md, now yours to fill in' save "$root/README.md" "$readme"
fi

if $dry; then echo 'Dry run, nothing was changed.'; fi
