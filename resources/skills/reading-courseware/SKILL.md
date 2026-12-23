---
name: reading-courseware
description: How to read course materials from Courseware ZČU (courseware.zcu.cz) for a subject. Use when a ZČU student asks for lecture slides, study materials, requirements or anything else published on a subject's courseware page.
---

# Reading Courseware ZČU

Courseware is the university's site for course materials. It has no public API, so nothing on this MCP server can read it. You read it the way a student does, with a browser or plain web fetch, and only when the user asks for it.

## Find the page

1. Get the subject's department and code, for example KIV and PPA1. `search-subjects` finds them from a name, and `get-grades` lists the caller's own.
2. Open `https://courseware.zcu.cz/portal/studium/courseware/{department}/{code}/` with both parts in lower case, for example `https://courseware.zcu.cz/portal/studium/courseware/kiv/ppa1/`.
3. The materials are usually under the "Studijní materiály" tab (`studijni-materialy.html`).
4. Some teachers keep materials somewhere else. `get-subject` returns a `url` for the subject's own page when it has one, and some courses use Moodle at `https://phix.zcu.cz`.

Most courseware pages are public. Try them without signing in first.

## When a page or file needs a login

Only the student signs in. The password never passes through you.

1. Say that the page needs the university login and ask whether to open a browser window for it.
2. Open the page in a browser the user can see, such as a built-in browser tool or Playwright in headed mode. Install it only if the user agrees.
3. Ask the user to sign in on the university's own login page. Wait until they say they are done. Never ask for the password, never type it, and never read it from the page.
4. Download only the files the user asked for.
5. Close the browser session when finished, so the sign-in does not linger.

Why this way: there is no API to ask for the files, and a password given to an assistant would be kept in the conversation. A sign-in the user does on the university's page gives you the files without ever giving you the password.

## If you have no browser

Give the user the courseware link and tell them which tab to open.
