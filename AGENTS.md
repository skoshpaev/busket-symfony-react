# Instructions for coding agents

- Read `README.md` and the relevant file in `docs/specifications/` before changing project behavior. Treat those specifications as the source of product requirements.
- Keep the public storefront in English and preserve the Russian and English administration interface unless the user requests a change.
- Do not invent workshop identity, contact details, products, prices, photographs, availability, or delivery terms. Use only details confirmed by the user.
- Run PHP, Composer, MySQL, Node, Vite, build, and test commands in their Docker Compose services. Do not install or rely on host runtimes for project work.
- Protect persistent database and photo data. Do not run `docker compose down --volumes` or delete volumes unless the user explicitly requests it.
- Write code comments in English.
- Keep changes within the requested scope and report the exact checks performed and their results.
- Do not create commits or push unless the user explicitly asks. Use the requested branch and do not rewrite published history without explicit authorization.
