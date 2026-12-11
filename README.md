# Mind Your Password

A web platform that checks how strong a password is and tells you exactly how to make it better. It also includes three hands-on tools for learning how passwords are protected (and broken): end-to-end encrypted messaging, a hash visualizer, and a reverse hash lookup.

Graduation project, Cyber Security Department, King Abdullah II School of Information Technology, University of Jordan (January 2026).

## Features

**Password testing**
- Rates any password from Weak to Very Strong and lists what to fix.
- Checks length, character variety, common passwords, repeated characters (`aaa`, `111`) and sequences (`12345`, `qwerty`).
- Keeps a history of every test, so users can track their progress.
- The scoring engine is written twice with the same rules: in PHP for the site (`includes/password_checker.php`) and as a standalone Python script (`python/check_password.py`).

**Encrypted messaging**
- Messages are encrypted in the browser with AES-256-GCM, using the Web Crypto API.
- Keys come from a shared passphrase through PBKDF2-SHA-256 (150,000 iterations, random 16-byte salt per conversation).
- Every message gets a fresh 12-byte IV. The server only ever stores ciphertext and the IV.
- An encrypted verifier lets both users confirm they share the same key without the server learning it.
- Conversations can be re-keyed: every message is re-encrypted with the new key.

**Hash visualizer and reverse lookup**
- Shows one password hashed with MD5, SHA-1, SHA-256, SHA-512 and bcrypt, side by side, with notes on brute-force, dictionary and rainbow-table attacks.
- The reverse lookup finds the word behind an MD5/SHA hash only if that word was hashed before, which shows how precomputed tables work and why salting defeats them.

**Account security**
- Passwords stored with bcrypt. Older SHA-256 hashes are upgraded to bcrypt automatically the next time that user logs in.
- Login lockout in tiers: 3 failures lock the account for 5 minutes, 2 more for 10 minutes, then 1 hour per further failure.
- Google reCAPTCHA v2 on login and registration.
- Prepared statements for every database query; output escaped with `htmlspecialchars`.

**Admin panel**
- Manage users, view all password tests, read activity logs (logins and logouts).
- Support tickets: users submit questions, admins reply and close them.

## Tech stack

| Layer | Technology |
| --- | --- |
| Front end | HTML5, CSS3, JavaScript, Web Crypto API |
| Back end | PHP 8.2 on Apache |
| Database | MySQL 8.0 |
| Scripting | Python 3 |
| Deployment | Docker, Docker Compose (Railway config included) |

## Running it locally

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/).

1. Clone the repository:

   ```bash
   git clone https://github.com/AbQaisi/Mind-Your-Password.git
   cd Mind-Your-Password
   ```

2. reCAPTCHA needs real keys from Google. To try the app without them, turn the check off for local use by adding this to the `app` service in `docker-compose.yml`:

   ```yaml
       environment:
         RECAPTCHA_DISABLE: "1"
   ```

   To use reCAPTCHA instead, set `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` there.

3. Start the containers:

   ```bash
   docker compose up --build
   ```

4. Open <http://localhost:8080> and register an account.

The database is created and seeded automatically from `mindyourpassword.sql` on first start. The seed data contains demo accounts only.

To deploy elsewhere, see `.env.example` for the supported database variables.

## Project structure

```
admin/       Admin panel pages and templates
user/        User pages: password test, history, messages, hash tools, tickets
includes/    Database connection, password checker, shared helpers, reCAPTCHA
python/      Standalone Python password checker
assets/css/  Stylesheets
docs/        Full project documentation (PDF)
```

## Testing

Tested manually (black-box) against the functional requirements: registration, login and lockout, access control between user and admin pages, password scoring from `123456` up to 16+ character mixed passwords, empty inputs, and the ticket system. Password evaluation runs in under 80 ms locally. Full test cases are in `docs/MindYourPassword documentation.pdf`.

## Known limitations

- The common-password list is short. A production version should check against a large breached-password list such as Have I Been Pwned.
- Encrypted messaging relies on users sharing the passphrase outside the app. A production messenger would use a key exchange such as Diffie-Hellman.
- The hash visualizer stores the words it hashes, so the reverse lookup has data to search. That is fine for a teaching tool, but don't type real passwords into it.

## Team

- Abdallah AlQaisi
- Laith Jabeeti
- Zaineh Hameed

Supervised by Dr. Nabeel Al-Assaf.
