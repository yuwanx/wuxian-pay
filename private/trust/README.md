Place the issuer RSA public key in `license-public.pem` in this directory.
Only the public key belongs here. The signing private key stays on the issuer service.
This directory is mounted read-only into the PHP container.
