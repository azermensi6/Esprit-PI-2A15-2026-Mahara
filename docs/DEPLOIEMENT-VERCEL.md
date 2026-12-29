# Mettre Mahara en ligne sur Vercel

Vercel construit le site avec le `Dockerfile.vercel` (le même Apache + PHP que XAMPP). La base est chez TiDB Cloud (compatible MySQL) ;
les sessions et les fichiers envoyés y sont aussi rangés, car le disque de Vercel est effacé à chaque redémarrage.

## 1. La base (TiDB Cloud)
1. Créer un compte sur https://tidbcloud.com, puis un cluster **Starter** (gratuit) dans la région **Frankfurt**.
2. Bouton **Connect** : générer le mot de passe, puis recopier HOST, USERNAME et PASSWORD dans `.env.vercel`.
3. Remplir la base (données fictives seulement, rien ne vient de votre base XAMPP) :

       C:\xampp\php\php.exe database/deploiement/installer.php

   Les mots de passe créés sont dans `acces-en-ligne.txt`.

## 2. Le site (Vercel)
Adresse : https://mahara-livid.vercel.app (projet `mahara`, équipe `mahara-devs`). Le code part du PC, sans passer par GitHub.

1. Une seule fois : `npx.cmd vercel@69.10.0 login`, puis coller le contenu de `.env.vercel` dans **Environment Variables**.
2. Après chaque changement du code :

       npx.cmd vercel@69.10.0 deploy --prod --scope mahara-devs

3. Garder GitHub débranché (**Settings > Git > Disconnect**) : sinon un envoi sur `main` remplacerait le site par la version de GitHub.

## Bon à savoir
- `.env.vercel` et `acces-en-ligne.txt` ne doivent jamais être envoyés sur GitHub (ils sont dans `.gitignore`).
- Remettre la démo à neuf avant de filmer : `C:\xampp\php\php.exe database/deploiement/installer.php --demo`
- Mahara Pass : l'étudiant connecté clique sur le chapeau, va à la dernière page et active son Pass. Le lien affiché sert au QR code
  et à la carte NFC. S'il change le code, il faut réécrire la carte.
- Fichiers envoyés : 4 Mo maximum (limite de Vercel).
