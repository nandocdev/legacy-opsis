#!/usr/bin/env node
import crypto from 'node:crypto';
import fs from 'node:fs';

const secret = process.argv[2];

if (!secret) {
  process.stderr.write('Uso: cat body.json | node sign_hmac.js <secret>\n');
  process.exit(1);
}

const body = fs.readFileSync(0);
const signature = crypto.createHmac('sha256', secret).update(body).digest('hex');
process.stdout.write(`${signature}\n`);
