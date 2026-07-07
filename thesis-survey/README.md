# Thesis survey — backend setup

Turns your questionnaire into a real online form: responses save to a
database, and you get a private dashboard to view them and export a CSV
for SPSS/Excel.

## Folder structure

```
thesis-survey/
├── schema.sql               ← import this first
├── api/
│   ├── config.php           ← DB credentials + admin password hash live here
│   ├── questions.php        ← canonical list of question keys (b1..g7)
│   ├── submit.php           ← saves a completed questionnaire (public)
│   ├── auth.php             ← admin login/logout
│   ├── summary.php          ← counts + demographic breakdowns (admin)
│   └── export.php           ← CSV download, wide format (admin)
├── admin/
│   └── index.html           ← your private dashboard
└── survey/
    └── index.html           ← the link you send to respondents
```

## 1. Local setup (XAMPP)

1. Copy the whole `thesis-survey/` folder into `htdocs/`.
2. Start Apache + MySQL in the XAMPP control panel.
3. Open phpMyAdmin → **Import** → select `schema.sql`. This creates the
   `thesis_survey` database with `responses` and `answers` tables.
4. Open `api/config.php` and confirm the DB credentials match your setup.
5. Set your admin password — from a terminal:
   ```
   php -r "echo password_hash('choose-a-strong-password', PASSWORD_DEFAULT);"
   ```
   Copy the output and paste it as the value of `ADMIN_PASSWORD_HASH` in
   `api/config.php`, replacing the placeholder. This password is only used
   to log into `/admin` — respondents never see or need it.
6. Visit:
   - Survey (send this link to respondents): `http://localhost/thesis-survey/survey/`
   - Admin dashboard (only for you): `http://localhost/thesis-survey/admin/`

## 2. Getting an actual shareable link

A `localhost` URL only works on your own computer. To get a link you can
actually send to firms for your thesis, you have two paths:

**A. Quick/temporary — ngrok** (same as your bulky-api testing flow)
```
ngrok http 80
```
This gives you a public URL like `https://xxxx.ngrok-free.app`. Share
`https://xxxx.ngrok-free.app/thesis-survey/survey/` — but note free ngrok
URLs expire when you stop the tunnel, so this is only good for short
testing windows, not for weeks of real data collection.

**B. Real hosting — recommended for actual data collection**
Get inexpensive PHP+MySQL hosting (many Ghanaian hosts, or something like
Hostinger/Namecheap) and:
1. Upload the `thesis-survey/` folder.
2. Import `schema.sql` via their phpMyAdmin.
3. Update `api/config.php` with the host's DB credentials and your admin
   password hash.
4. Your survey link becomes something like
   `https://yourdomain.com/survey/` — that's what you send to respondents.

## 3. How responses reach you

1. A respondent fills the form at `survey/index.html` and submits.
2. It POSTs to `api/submit.php`, which validates every field and Likert
   score server-side (so a broken or tampered request can't corrupt your
   data), then saves the demographic info to `responses` and each of the
   41 statement scores to `answers`.
3. You log into `admin/index.html` with your password to see live counts
   and demographic breakdowns.
4. Click **Download CSV** anytime to get all responses in wide format —
   one row per respondent, one column per question (`b1`...`g7`) — ready
   to import straight into SPSS or Excel for your analysis.

## 4. Security notes

- `api/config.php` holds your admin password as a **hash**, not plain
  text — that file is enough on its own; there's no separate admin
  accounts table since this is a single-owner survey.
- Session cookies protect `/admin` — nobody can view responses or export
  data without logging in first.
- Once you're on HTTPS hosting, consider adding
  `ini_set('session.cookie_secure', 1);` near the top of `api/config.php`.

## 5. If you add or edit questions later

Keep three places in sync:
- The `statements` array for that section in `survey/index.html`
- The `count` for that section in `api/questions.php`'s `LIKERT_SECTIONS`
- Nothing else — `submit.php` and `export.php` both read from
  `questions.php`, so they'll pick up the change automatically.
