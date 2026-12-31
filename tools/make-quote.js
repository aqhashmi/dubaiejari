/* Optional local utility to generate a secure payment reference and quote JSON.
   Usage: node make-quote.js 2500 "Confirmed service description" 2027-01-10T18:00:00+04:00
   Only run AFTER eligibility, final amount, tax and terms are agreed. */
'use strict';
const crypto=require('crypto');
const [amount,description,expires]=process.argv.slice(2);
if(!amount||!/^\d+(\.\d{1,2})?$/.test(amount)||Number(amount)<1||Number(amount)>999999.99||!description||!expires||Number.isNaN(Date.parse(expires))||Date.parse(expires)<=Date.now()){console.error('Provide amount in AED, description and future ISO expiration.');process.exit(1)}
const reference=crypto.randomBytes(24).toString('hex');
console.log(JSON.stringify({[reference]:{amount_fils:Math.round(Number(amount)*100),description,expires_at:expires,eligible:true}},null,2));
