---
name: analyse-app-web-restes-a-faire
description: "Use when: analyzing a web app in this workspace and identifying what remains to be done, broken integrations, and next priorities."
---

# SKILL: Analyse du web app et évaluation des restes à faire

## Objectif

Ce skill sert à analyser rapidement une application web du dépôt, à comparer son état de mise en œuvre à la documentation et aux services/API déjà fournis, puis à produire une synthèse claire des tâches restantes, priorités, blocages et points d’intégration.

## Workflow

1. Définir la cible d’analyse
   - Identifier le dossier applicatif web concerné, par exemple `TransportCI-Company-Web/`.
   - Vérifier le type d’application: frontend React/Vite, backend PHP, API mock ou réelle.

2. Lire les artefacts d’état
   - Vérifier le fichier `README.md`, `STATUS.md`, `README_COMPLET.md`, `INDEX.md` ou `API_COMPLETE.md` si présent.
   - Comparer les statements de complétude avec la structure réelle des services et fichiers de code.

3. Inspecter les points d’intégration
   - Repérer les fichiers `src/services/*.ts` ou `src/*.tsx` avec morceaux `TODO`, `MOCK`, routes API commentées ou endpoints documentés.
   - Repérer tout appel de `public/index.php?url=` ou `apiRequest` déjà préparé.

4. Vérifier la faisabilité du build
   - Lancer la commande de build du projet web si possible.
   - Reporter les erreurs ou warnings de compilation.

5. Produire la synthèse des tâches restantes
   - Séparer les éléments déjà livrés, prêts à intégrer, à compléter ou uniquement documentés.
   - Prioriser par ordre: intégration backend, QR scanner réel, audio, polish UI, actions marketing/production.

## Critères de qualité

- La réponse doit distinguer les livrables terminés, les livrables partiellement prêts et les points non couverts.
- Elle doit citer des artefacts concrets du projet: services, composants, contrôleurs PHP, endpoints et documentations.
- Elle doit rester factuelle, ne pas sur-interpréter les statuts fournis dans les README si le code ou le build montre un écart.
- Elle doit proposer des actions concrètes et ordonnées par priorité.

## Arbre de décision

- Si le projet contient un front React avec mock data, déclarer l’étape “frontend mock complet mais intégration côté API non finale”.
- Si les services API existent déjà dans `src/services`, noter la préparation d’une couche client d’API distincte.
- Si le `public/index.php` n’expose pas encore les endpoints de routes et contrôleurs de validation, placer ces points comme “à faire côté backend”.
- Si les composants contiennent `TODO`, `MOCK` ou `html5-qrcode`/`Howler.js` en commentaires, les présenter comme “restes à faire” et non comme finalisés.

## Output attendu

Le résultat doit être une brève analyse du projet web en français ou en anglais, avec:

- une liste des livrables déjà faits,
- une liste des éléments restants,
- un ordre d’action sur la base de priorité,
- un signal clair si le projet est “mocked frontend only” ou “ready for real API integration”.
