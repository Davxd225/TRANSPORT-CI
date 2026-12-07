# Philosophie de design — TransportCI

> **Note de cadrage :** aucun PRD formel n’était joint à la demande. Cette direction s’appuie sur le contexte produit déjà fourni : rechercher et réserver un trajet interurbain en Côte d’Ivoire, obtenir un billet fiable, puis permettre aux agents et aux responsables de gérer les départs et les opérations.

## Direction en une phrase

**TransportCI est le repère fiable qui relie chaque voyageur à son prochain départ — et donne aux équipes la maîtrise nécessaire pour le faire partir à l’heure.**

Le même langage visuel accompagne le voyageur, l’agent d’embarquement et le gestionnaire. Il reste accueillant et simple sur mobile, précis et dense juste ce qu’il faut sur le Web.

## Métaphore de marque — La ligne sûre, de gare en gare

La marque emprunte à la signalétique d’une gare bien organisée : une destination lisible, une ligne continue, des étapes compréhensibles et un départ sans surprise. La ligne représente à la fois l’itinéraire du voyageur et le fil conducteur des opérations.

Cette métaphore doit se traduire par :

- des trajets et étapes présentés dans un ordre évident ;
- des statuts explicites — réservé, à payer, confirmé, embarqué, terminé ;
- un accent orange qui attire l’œil vers le prochain geste, sans concurrencer l’information ;
- des repères locaux authentiques dans les noms, lieux et contenus, sans folklore décoratif.

## Cible émotionnelle

**Avant et pendant le voyage :** se sentir rassuré, orienté et en contrôle. Le prix, l’horaire, le lieu de départ et l’état du billet ne doivent jamais être difficiles à trouver.

**Pour les équipes :** se sentir efficaces et sûres de leurs actions. Une validation, une clôture ou une anomalie doit produire un retour clair, sans ambiguïté sur son effet.

La personnalité est **chaleureuse, directe, fiable et contemporaine** — jamais institutionnelle au point d’être froide, ni promotionnelle au point de sembler peu crédible.

## Références visuelles à adopter

Ces références inspirent des principes précis ; elles ne sont pas à reproduire à l’identique.

1. **Google Maps — lecture des itinéraires et du temps**  
   Adopter la hiérarchie entre origine, destination, étapes et durée. Une ligne d’itinéraire doit aider à se repérer, pas devenir une illustration envahissante.
2. **SNCF Connect — parcours de réservation ferroviaire**  
   Adopter la progression claire entre recherche, choix, paiement et titre de transport, ainsi que la présentation comparable des options de départ.
3. **Stripe Dashboard — interfaces d’exploitation**  
   Adopter la typographie sobre, les tableaux lisibles, les statuts consistants et la séparation nette entre indicateurs et actions.
4. **Signalétique des gares routières d’Abidjan et des villes desservies**  
   Adopter les repères concrets, les destinations visibles et le langage simple d’orientation. Garder l’inspiration dans la structure, pas dans une imitation littérale de panneaux.

## Anti-patterns à bannir

- Copier la palette tricolore ivoirienne comme motif omniprésent ou ajouter des drapeaux à des éléments sans fonction.
- Afficher des itinéraires, prix, passagers, avis ou indicateurs de démonstration comme s’ils étaient réels.
- Employer un faux état de succès, une confirmation optimiste ou une animation lorsque l’action n’a pas été enregistrée par l’API.
- Cacher le prix total, l’heure, le lieu de départ ou le statut du billet derrière plusieurs écrans.
- Utiliser la couleur seule pour exprimer un état : toujours ajouter un libellé et, si utile, une icône.
- Transformer chaque information en carte à coins arrondis, multiplier les ombres, les dégradés, les effets de verre ou les grands aplats saturés.
- Présenter un tableau de bord opérationnel comme une page marketing, ou surcharger les écrans mobiles avec des données de supervision.
- Faire de la carte un passage obligatoire pour une recherche de trajet qui se comprend mieux sous forme de liste.
- Utiliser des photos génériques de bus ou des illustrations décoratives qui ne correspondent pas aux véhicules et aux lieux du service.
- Employer une esthétique « IA » générique — halos violets, dégradés futuristes ou assistant intrusif — sans bénéfice utilisateur démontré.
- Réduire les zones tactiles, les contrastes ou la taille des libellés pour faire tenir davantage d’informations.

## Tokens de design

Les valeurs ci-dessous définissent la cible commune Web et mobile. Les couleurs orange déjà visibles côté Web et l’emploi de Geist constituent des points de continuité ; la palette neutre actuelle du mobile est trop générique pour porter seule l’identité. Voir [`DIRECTEUR-APP/src/index.css`](./DIRECTEUR-APP/src/index.css), [`DIRECTEUR-APP/src/App.css`](./DIRECTEUR-APP/src/App.css) et [`TransportCI-Mobile/src/constants/theme.ts`](./TransportCI-Mobile/src/constants/theme.ts).

### Couleurs

| Token | Valeur | Usage |
|---|---|---|
| `brand.ink` | `#173447` | Titres, navigation, surfaces de marque |
| `brand.blue` | `#1D5B78` | Action principale, liens et focus |
| `brand.orange` | `#E77924` | Accent, repère de trajet, mise en évidence |
| `brand.orangeStrong` | `#A94708` | Texte orange et bouton orange avec texte blanc ; contraste renforcé |
| `surface.canvas` | `#F6F7F4` | Fond général clair, légèrement chaud |
| `surface.default` | `#FFFFFF` | Cartes, formulaires et panneaux |
| `surface.subtle` | `#EDF2F1` | Zones secondaires et éléments sélectionnés |
| `text.primary` | `#1D2932` | Texte principal |
| `text.secondary` | `#56656D` | Descriptions et métadonnées |
| `border.default` | `#D9E1E0` | Séparateurs et contours |
| `status.success` | `#147653` | Confirmé, payé, embarqué |
| `status.warning` | `#9A5700` | En attente, attention nécessaire |
| `status.danger` | `#B42318` | Échec, annulation ou action destructive |
| `status.info` | `#245B91` | Information neutre |

**Règle d’usage :** les boutons principaux utilisent `brand.blue` avec texte blanc. Réserver `brand.orange` aux accents et aux repères visuels ; pour du texte orange ou un bouton orange avec texte blanc, employer `brand.orangeStrong`. Ne jamais coder une signification métier avec la seule couleur.

Pour le thème sombre, conserver les couleurs de statut comme accents et inverser les surfaces : fond `#101A20`, surface `#18262E`, surface secondaire `#22343D`, texte principal `#F4F7F6`, texte secondaire `#B2C0C4`, bordure `#34464E`. Vérifier le contraste des accents dans chaque contexte.

### Typographie

- **Famille commune :** `Geist Variable` sur le Web ; sans-serif système sur iOS et Android. Garder des métriques et une hiérarchie cohérentes entre plateformes.
- **Poids :** 400 pour le texte courant, 500 pour les contrôles et libellés, 600 pour les titres de section, 700 pour les titres de page et chiffres clés.
- **Échelle :**

| Token | Taille / interligne | Usage |
|---|---:|---|
| `type.caption` | 12 / 16 px | Aide et métadonnées |
| `type.label` | 14 / 20 px | Libellés de champs et statuts |
| `type.body` | 16 / 24 px | Lecture et actions principales |
| `type.subtitle` | 18 / 26 px | En-têtes de cartes et étapes |
| `type.title` | 24 / 32 px | Titres d’écran mobile |
| `type.display` | 32 / 40 px | Titres Web et chiffres mis en avant |

Les montants, horaires et numéros de siège doivent rester faciles à comparer ; utiliser des chiffres tabulaires lorsque la plateforme le permet. Ne pas descendre sous 12 px pour une information utile au parcours.

### Échelle d’espacement

Base de **4 px**, appliquée de façon identique sur Web et mobile :

`space.1 = 4` · `space.2 = 8` · `space.3 = 12` · `space.4 = 16` · `space.5 = 20` · `space.6 = 24` · `space.8 = 32` · `space.10 = 40` · `space.12 = 48` · `space.16 = 64`

- Contrôles compacts : 8–12 px d’espacement interne.
- Boutons et champs usuels : 12–16 px d’espacement interne.
- Groupes de formulaire et cartes : 16–24 px.
- Séparation de sections : 32–48 px sur mobile, jusqu’à 64 px sur grand écran.
- Préférer des espaces réguliers à des séparateurs décoratifs.

### Rayons de bordure

| Token | Valeur | Usage |
|---|---:|---|
| `radius.sm` | 6 px | Petits champs, badges |
| `radius.md` | 10 px | Boutons et champs |
| `radius.lg` | 14 px | Cartes et panneaux |
| `radius.xl` | 20 px | Surfaces de mise en avant |
| `radius.pill` | 999 px | Pastilles et filtres courts uniquement |

Utiliser un contour fin avant une ombre. Les ombres doivent signaler une élévation ou une superposition, pas décorer chaque conteneur.
