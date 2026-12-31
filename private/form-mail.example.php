<?php
// Rename to form-mail.php INSIDE the private folder, outside public_html.
// Enter the mailbox password yourself in hPanel; never upload this file publicly.
return [
  'smtp_host' => 'smtp.hostinger.com',
  'smtp_port' => 465,
  'smtp_security' => 'ssl',
  'smtp_user' => 'info@dubaiejariservices.com',
  'smtp_password' => '',
  'recipient' => 'info@dubaiejariservices.com', // Inquiry recipient is enforced in submit.php
];
