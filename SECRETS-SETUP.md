# TapPill secrets setup (do this ONCE)

Passwords now live on the server only, never in git. The repository
can be public or private and leaks nothing.

## Step 1: create the file in Hostinger
1. hPanel -> Files -> File Manager -> "Access files of tappill.com"
2. Go to  domains / tappill.com /  (you should see public_html here; do NOT go inside it)
3. If a folder named **tappill_private** is not here, create it.
   (It may already exist: it holds the leads database.)
4. Inside tappill_private, create a file named exactly **secrets.php**
5. Copy everything from SECRETS-TEMPLATE.php in this repo, paste it in,
   and set a long admin_password. Save.

## Step 2: mailbox
hPanel -> Emails -> create **info@tappill.com** (optionally forward to Gmail).
Verification emails are sent from this address.

## Step 3: test
- https://tappill.com/leads.php -> log in with your password
- In the app, use 4 sessions -> gate appears -> sign up with a real email
  -> confirmation email arrives -> click the link -> app unlocks, avatar appears

## If secrets.php is missing
The app still runs; the leads panel refuses all logins (fails safe).

## IMPORTANT
Any old admin password that was ever committed to git is exposed.
Set a NEW one in secrets.php.
