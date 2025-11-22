# City of Gold International Ministries — Website

This repository contains the source code for the City of Gold International Ministries website and small PHP API used locally (XAMPP-based). It includes the public site pages, a minimal PHP API under `api/`, and a couple of helper scripts in `tools/` used for migrations and admin setup.

Contents
- `index.html`, `admin.php`, other front-end pages
- `site.css`, `script.js`
- `api/` PHP endpoints: auth, admins, registrations, etc.
- `tools/` migration and admin helper scripts
- `images/` site images
- `migrations/` SQL migration files

Local setup
1. Install XAMPP (or PHP + MySQL) on Windows.
2. Copy this folder into your web root (e.g. `C:\xamppp\htdocs\chu nw`).
3. Ensure `api/db.php` has correct DB connection settings for your local MySQL instance.
4. Import `api/schema.sql` into your MySQL database to create tables, or use the migration scripts in `migrations/`/`tools/`.
5. Open the site in your browser: `http://localhost/chu%20nw/` or `http://localhost/chu%20nw/index.html`.

GitHub export / push instructions
1. Create a new repository on GitHub (via the website or using the `gh` CLI):

   - Web: Create a new repo and copy the 'git remote add origin' URL.
   - gh CLI: `gh repo create <your-org-or-username>/<repo-name> --public --source=. --remote=origin`

2. Add remote and push (example):

```
git remote add origin https://github.com/<your-username>/<repo-name>.git
git branch -M main
git push -u origin main
```

Notes
- This repository contains sensitive files such as `api/db.php` that include local DB credentials. Before pushing to a public repo, replace credentials or remove `api/db.php` and add a template `api/db.example.php` that documents required env variables.
- Consider using a private repository for local or staging code containing credentials.

If you want, I can attempt to initialize the git repository here and create the initial commit. I can also attempt to create the GitHub repository using the `gh` CLI if you confirm the CLI is installed and authenticated in this environment.
