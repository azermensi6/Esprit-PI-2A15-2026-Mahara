# Démo Mahara : comptes et scénario de la vidéo

Juste avant de tourner (dates recalculées, scènes remises à zéro) :

    C:\xampp\php\php.exe database/demo/seed-demo.php installer

Après la vidéo, pour retirer la démo sans toucher aux autres données :

    C:\xampp\php\php.exe database/demo/seed-demo.php retirer

Les personnes, entreprises et cartes étudiantes sont fictives. Ne jamais installer la démo sur un site en ligne.

## Comptes (mot de passe : constante `MDP` en haut de `seed-demo.php`)

| Email | Rôle | Sert à montrer |
|---|---|---|
| leila@mahara.test | Cliente | Comparaison, paiement OTP, confirmation, factures |
| walid@mahara.test | Client | Retard de livraison, remboursement |
| dorra@mahara.test | Association vérifiée | Missions citoyennes |
| rania@mahara.test | Étudiante | Portfolio, badges, avis, rappel de livraison |
| youssef@mahara.test | Étudiant | Formation à terminer, certificat |
| nadia@mahara.test | Recruteuse | Entreprise, offres, talents |

Pour le back office, utilisez votre compte administrateur habituel.

## Scénario

1. **Visiteur** : accueil, recherche, missions ouvertes, galerie des réalisations.
2. **Rania** : portfolio, niveau et badges, profil public avec ses avis, messagerie avec Leïla. Un rappel « à livrer dans moins de 24 h » arrive pour les badges du congrès.
3. **Leïla, choisir** : Candidatures reçues, « Comparer les 4 candidats » (identité visuelle), changer les poids, accepter Rania.
4. **Leïla, payer** : mission « Page d'inscription à un congrès », demander le code, le saisir (affiché à l'écran sans SMTP), puis facture et PDF.
5. **Leïla, confirmer** : mission « Programme bilingue », ouvrir le PDF livré, confirmer la livraison, donner un avis. Le paiement est libéré.
6. **Rania, livrer** : Mes candidatures, déposer un fichier pour les badges.
7. **Walid** : Mes réclamations (retard ouvert automatiquement), Mes paiements (remboursement demandé).
8. **Youssef** : formation « Créer un site responsive en 5 projets », forum, terminer, certificat, puis vérification publique du code.
9. **Nadia** : offres, annuaire des talents trié par note de confiance.
10. **Admin** : tableau de bord et vue en direct ; accepter le remboursement de Walid ; vérifier la carte de Salma, l'entreprise Voiles Commerce et l'organisme de Fethi ; activer les comptes de Ghada et Bilel ; historique des candidatures et journal de sécurité.
11. **Coming soon : Mahara Pass** (10 à 15 secondes). Une démo existe dans le site : cliquer sur le chapeau à côté de EN / FR (compte `rania@mahara.test`, ou sans compte pour le spécimen). La carte NFC et le code personnel de chaque étudiant n'existent pas encore.
    - Image : un téléphone scanne un QR code ou touche une carte NFC, un passeport Mahara s'ouvre, les pages montrent l'identité, les compétences, puis des tampons de missions réussies.
    - Voix : « Bientôt, chaque étudiant aura son Mahara Pass : un scan, et ses compétences vérifiées s'ouvrent comme un passeport. »
    - Texte à l'écran, visible pendant toute la scène : « Bientôt disponible ».
