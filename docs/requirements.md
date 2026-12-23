# Requirements

## Scope
In: public DNS lookup, nine configuration checks, score, saved history.
Out: port scanning, penetration testing, DNS changes, private data, paid features.

## Stakeholders
| Stakeholder | Interest |
|---|---|
| Domain owner or beginner | Understand settings and what to fix |
| Student team | Build, explain and maintain the app |
| Course instructor | Assess it against the CNC111 rubric |
| Owners of scanned domains | Public data only; their lookups appear in shared History |
| DNS resolver and database providers | External services the app depends on |

## Functional requirements
- FR1 Accept a domain and validate it in the browser and on the server.
- FR2 Retrieve A, AAAA, MX, NS, TXT, CNAME and SOA records, plus CAA, DMARC and PTR.
- FR3 Show progress, and clear validation, timeout and lookup errors.
- FR4 Run nine checks and score them out of 100 (rules in the README).
- FR5 Show recommendations, points and records.
- FR6 Save each successful lookup, including partial ones.
- FR7 List the latest 100 lookups and reopen one without new DNS queries.

## Non-functional requirements
- NFR1 Usability: plain-language results; layout adapts to narrow screens.
- NFR2 Accessibility: labels, skip link, visible focus, status in words as well as color.
- NFR3 Security: escaped output, parameterized queries, credentials outside the web root.
- NFR4 Reliability: 4 s timeout per DNS query, 60 s browser limit; partial failures are shown.
- NFR5 Maintainability: PHP, CSS and JavaScript separated; no framework.
- NFR6 Markup: XHTML 1.0 Strict; JavaScript never builds or replaces HTML.

## Use cases
| Use case | Main flow | Alternatives |
|---|---|---|
| Scan domain | Enter domain, wait, read Results | Invalid input, nonexistent domain, timeout; save failure shows Results with a warning |
| Read Security Guide | Open the guide from the menu | None |
| Browse history | Open History | No entries; database unavailable |
| Open saved report | Choose Open in History | Report not found; database unavailable |
