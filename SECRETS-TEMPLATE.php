<?php
/* ============================================================
   secrets.php  —  THE ONLY FILE THAT HOLDS TAPPILL'S SECRETS
   ------------------------------------------------------------
   Where this file must live (NOT in public_html, NOT in git):

     domains/tappill.com/tappill_private/secrets.php

   Git deploys never touch that folder, so this file survives
   every push, every redeploy, and every repo change.

   Fill in the values below, save, done.
   ============================================================ */

return [

    /* Password for https://tappill.com/leads.php
       Make it long. Blank = the panel stays locked to everyone. */
    'admin_password' => 'PUT-A-LONG-PASSWORD-HERE',

    /* Where signup notifications go, and the address verification
       emails are sent from. Create info@tappill.com in hPanel -> Emails. */
    'notify_email' => 'info@tappill.com',
    'from_email'   => 'info@tappill.com',

];
