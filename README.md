# DCOMP207 Assignment 1 - PHP Authentication System and Dashboard
Organisation: AJS Consultancy and Logistics. Backend: Supabase.

## 1. Create the table (once)
In Supabase: SQL Editor > New query > paste and run:

```sql
create table if not exists public.web_users (
  id uuid primary key default gen_random_uuid(),
  full_name text not null,
  email text not null unique,
  password_hash text not null,
  created_at timestamptz not null default now(),
  last_login timestamptz
);
-- Lock the table: only the server-side service role key can use it
alter table public.web_users enable row level security;
```

## 2. Configure Supabase
Set the `SUPABASE_URL` and `SUPABASE_SERVICE_KEY` environment variables
(Project Settings > API) before starting PHP. The service role key is
server-side only; never commit it or put it in HTML/JavaScript. Rotate any key
that has previously been committed or shared.

In PowerShell, set them for the current terminal session:

```powershell
$env:SUPABASE_URL = 'https://your-project.supabase.co'
$env:SUPABASE_SERVICE_KEY = '<your-new-service-role-key>'
```

## 3. Run it
Needs PHP 8+ with the `curl` extension enabled.

    php -S localhost:8000

Then open http://localhost:8000

If cURL reports an SSL certificate error on Windows, set `curl.cainfo` in php.ini to a CA bundle (cacert.pem).

## Files
| File | Purpose |
|---|---|
| index.php | Home page |
| signup.php | Registration form |
| login.php | Login form |
| dashboard.php | Personalised dashboard (login required) |
| logout.php | Ends the session |
| config.php | Supabase keys, site name, footer, logo |
| includes/supabase.php | Supabase REST helper (cURL) |
| includes/auth.php | Sessions, CSRF, flash messages |
| includes/header.php, footer.php | Shared layout (logo, nav, copyright footer) |
| assets/css/style.css | Styling (Tahoma) |

## Security features
- `password_hash()` / `password_verify()` (bcrypt); plain passwords are never stored
- Row Level Security on the table; only the server holds the service key
- Output escaping with `htmlspecialchars` (prevents XSS)
- CSRF token on every form
- `session_regenerate_id()` on login; full session + cookie destruction on logout
- Generic "Invalid email or password" message
