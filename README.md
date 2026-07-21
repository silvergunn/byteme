# DG Essentials

An immersive, editorial storefront for an ultra-premium menswear essentials label.

## View locally

With XAMPP running, open:

`http://localhost/finals/`

Or start PHP's local server from this directory:

```bash
php -S localhost:8000
```

Then visit `http://localhost:8000/index.php`.

## Experience

- Full-screen campaign entrance with ambient motion
- Asymmetric collection layout with detail-to-look transitions
- Hover and keyboard-accessible sizing and quick add
- Horizontal material studies for cotton, knit, and wool
- Editorial story with integrated product purchase
- Slide-out navigation and responsive mobile layouts
- Customer registration, sign-in, account security, and persistent saved bags
- Guest-to-account cart merging with selected sizes and quantities
- Separate administrator membership area

## Product data

Products are defined in `data/products.php`. Campaign assets live in `assets/`.

## Admin

Import the MySQL schema through phpMyAdmin:

`database/dg_essentials.sql`

The application uses the standard XAMPP MySQL defaults: database
`dg_essentials`, user `root`, and an empty password. These values can be
overridden with `DG_DB_HOST`, `DG_DB_PORT`, `DG_DB_NAME`, `DG_DB_USER`, and
`DG_DB_PASS` environment variables.

Then open `admin/login.php`. The seeded administrator is `admin` with password
`adminpass`; change it after the first login.

## Customer accounts

Customers can register through `register.php`, sign in through `login.php`, and
manage their account through `account.php`. Guest bag items are merged into the
customer's database-backed saved bag at registration or sign-in.

## Netlify deployment

Netlify does not run the PHP/MySQL application. A static storefront edition is
generated in the `netlify/` directory while the full admin version remains on
XAMPP.

Refresh the static edition after storefront changes:

```bash
php build-netlify.php
```

For a manual Netlify Drop deployment, upload only the `netlify/` directory. For
a Git-connected project, `netlify.toml` sets `netlify/` as the publish directory.
The static edition uses local browser storage for the bag; admin and database
features require PHP hosting.
