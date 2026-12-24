# Contributing

## Commits

Use [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/), with a scope when it helps:

```
fix(billing): round totals before tax
feat(export): add CSV download
refactor: split the invoice query
```

- Each commit is one step a reviewer can follow. Avoid both a single huge commit and a trail of tiny ones.
- Say what changed in the title. Say why in the body when it isn't obvious.
- Mark unfinished work `wip:` or `wip(scope):`. CI won't pass a ready pull request that still has one.

Pull requests are merged by rebase, so your commits land on `main` as they are.

## Pull requests

1. Branch from `main`. Keep the branch short-lived and about one thing.
2. Open the pull request as a **draft** and fill in the template, including which model and harness wrote it.
3. Get CI green. Review starts after that.
4. Mark it ready when it's the owner's turn to look. Only the owner merges.

## Review comments

Check each comment against the code before acting on it. Reviewers are wrong sometimes, and "no, because ..." is a good answer. Fix the ones that are right and say which you refused.

Once the review is done, fold small fixes into the commits they belong to:

```sh
git commit --fixup=<commit>
GIT_SEQUENCE_EDITOR=: git rebase -i --autosquash --keep-base origin/main
git diff ORIG_HEAD   # prints nothing: folding must not change the code
git push --force-with-lease
```

Fold before you push, so no `fixup!` commits reach GitHub. Force-pushing your own pull request branch is fine.
