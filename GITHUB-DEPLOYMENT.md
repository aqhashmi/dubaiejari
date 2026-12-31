# GitHub and Hostinger

The repository is the complete Dubai Ejari Services source and pre-generated website.
The deployable document root is **public_html/** — not the repository root.

- Keep your existing Hostinger website backed up before the first deployment.
- Publish only the contents of public_html/ to the domain's web document root.
- The private/ directory contains examples only. On Hostinger, create the production
  private directory alongside (outside) public_html, not inside it.
- Configure the actual private/config.php, private/form-mail.php, and quotes.json
  directly on your server. Never commit them, customer enquiry files, rate-limit
  files, API keys, Stripe keys, passwords or environment files.
- Preserve the private storage directory across deployments.
- See README.md and FORM-REPAIR-INSTRUCTIONS.txt for installation, SMTP, Stripe,
  and form testing instructions.
- A repository connection is not a live deployment. Automatic deployment must be
  configured separately on Hostinger after checking its document-root behavior.
- GitHub Pages serves static content and cannot run the PHP backend.
