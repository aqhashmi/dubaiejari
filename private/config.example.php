<?php
// Copy to config.php OUTSIDE public_html. Do not share or upload secrets to public_html.
return [
  'base_url' => 'https://dubaiejariservices.com',
  'smtp_host' => 'smtp.hostinger.com',
  'smtp_port' => 465,
  'smtp_security' => 'ssl', // ssl for 465, starttls for 587
  'smtp_user' => '', // complete sending mailbox address
  'smtp_password' => '', // mailbox password
  'recipient' => '', // inbox that receives requests and payment notifications
  'stripe_secret' => '', // sk_test_... during testing, then live secret from Stripe
  'stripe_webhook_secret' => '', // whsec_... for configured endpoint
  'quote_file' => __DIR__.'/quotes.json',
  'storage' => __DIR__.'/storage',
];
