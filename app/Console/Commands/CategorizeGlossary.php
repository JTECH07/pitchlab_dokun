<?php

namespace App\Console\Commands;

use App\Models\GlossaryTerm;
use Illuminate\Console\Command;

/**
 * Catégorisation automatique du glossaire par règles déterministes sur la
 * définition française (+ contexte/thème quand présent). Ne remplit que les
 * catégories vides, sauf avec --all (les 18 termes curatés du seeder restent
 * protégés dans les deux cas).
 */
class CategorizeGlossary extends Command
{
    protected $signature = 'dokun:categorize-glossary {--all : Recatégoriser aussi les termes déjà catégorisés (hors termes curatés)}';

    protected $description = 'Attribue une catégorie (santé, nourriture, artisanat…) aux termes du glossaire sans catégorie';

    /** Mots-clés (sans accents, minuscules) -> catégorie. L'ordre fait foi. */
    private const RULES = [
        'greeting' => ['bonjour', 'merci', 'bienvenue', 'salut', 'au revoir', 'comment vas', 'bonne journee', 'bonne soiree', 'salutation', 'accueil'],
        'commerce' => ['argent', 'prix', 'vendre', 'acheter', 'achat', 'vente', 'marchand', 'marchande', 'payer', 'payement', 'paiement', 'monnaie', 'coute', 'couter', 'negocier', 'client', 'boutique', 'magasin', 'marche aux', 'au marche'],
        'body' => ['tete', 'oeil', 'yeux', 'nez', 'bouche', 'dent', 'langue', 'oreille', 'cou', 'epaule', 'dos', 'ventre', 'poitrine', 'main', 'doigt', 'bras', 'jambe', 'pied', 'genou', 'peau', 'cheveux', 'sang', 'os', 'corps', 'visage', 'front', 'joue', 'levre', 'machoire'],
        'food' => ['manger', 'nourriture', 'aliment', 'plat', 'riz', 'igname', 'mais', 'manioc', 'huile', 'sel', 'sucre', 'viande', 'poisson fume', 'fruit', 'legume', 'sauce', 'boire', 'boisson', 'pain', 'patate', 'banane', 'orange', 'citron', 'piment', 'farine', 'cuisine', 'cuire', 'recette', 'dejeuner', 'diner'],
        'health' => ['maladie', 'fievre', 'medicament', 'guerir', 'soigner', 'douleur', 'medecin', 'hopital', 'pharmacie', 'blessure', 'sante', 'malade', 'toux', 'gripp', 'plaie', 'infirmier', 'traitement'],
        'animals' => ['animal', 'chien', 'chat', 'poulet', 'coq', 'poule', 'chevre', 'mouton', 'boeuf', 'vache', 'porc', 'oiseau', 'serpent', 'insecte', 'abeille', 'fourmi', 'moustique', 'poisson', 'grenouille', 'souris', 'rat', 'elephant', 'singe', 'lion', 'hyene'],
        'plants' => ['arbre', 'feuille', 'plante', 'fleur', 'graine', 'coton', 'palmier', 'racine', 'herbe', 'arbuste', 'foret', 'bois'],
        'family' => ['mere', 'pere', 'frere', 'soeur', 'enfant', 'famille', 'mari', 'femme', 'epouse', 'epoux', 'grand-mere', 'grand-pere', 'bebe', 'fils', 'fille', 'oncle', 'tante', 'cousin', 'neveu', 'niece', 'parent'],
        'religion' => ['dieu', 'esprit', 'priere', 'prier', 'temple', 'fetiche', 'ancetre', 'culte', 'vaudou', 'eglise', 'mosquee', 'sorcier', 'sorcellerie', 'benediction', 'religion', 'sacre', 'autel'],
        'craft' => ['poterie', 'argile', 'canari', 'tisser', 'tissage', 'tissu', 'artisan', 'sculpture', 'sculpter', 'masque', 'fabriquer', 'fabrication', 'outil', 'four', 'cuisson de', 'panier', 'vannerie', 'forgeron', 'bijou', 'teinture', 'indigo', 'metier a tisser', 'modele', 'modeler', 'faconn'],
        'home' => ['chambre', 'porte', 'toit', 'meuble', 'lit', 'table', 'chaise', 'ustensile', 'balai', 'lampe', 'habitation', 'cour', 'cuisine de', 'piece'],
        'place' => ['maison', 'atelier', 'village', 'ville', 'quartier', 'lagune', 'fleuve', 'riviere', 'marche', 'ecole', 'hopital de', 'bureau', 'route', 'rue', 'pont', 'port'],
        'nature' => ['soleil', 'lune', 'pluie', 'vent', 'ciel', 'etoile', 'saison seche', 'saison des pluies', 'terre', 'sol', 'sable', 'poussiere', 'foudre', 'tonnerre', 'arc-en-ciel'],
        'time' => ['demain', 'hier', 'cette semaine', 'semaine', 'le mois', 'annee', "aujourd'hui", 'matin', 'soir', 'nuit', 'aube', 'midi', 'heure'],
    ];

    public function handle(): int
    {
        $query = GlossaryTerm::query()
            ->when(! $this->option('all'), fn ($q) => $q->where(fn ($w) => $w->whereNull('category')->orWhere('category', '')))
            // Les 18 termes curatés du GlossarySeeder (sort_order 1..18 + catégories manuelles) sont protégés.
            ->whereNotIn('id', GlossaryTerm::query()->orderBy('sort_order')->where('sort_order', '>', 0)->where('sort_order', '<=', 18)->pluck('id'));

        $counts = [];
        $total = 0;

        $query->chunkById(500, function ($terms) use (&$counts, &$total) {
            foreach ($terms as $term) {
                $category = self::classify($term);
                $term->update(['category' => $category]);
                $counts[$category] = ($counts[$category] ?? 0) + 1;
                $total++;
            }
        });

        $this->info("Catégorisation : {$total} terme(s) traité(s).");
        foreach ($counts as $category => $n) {
            $this->line("  {$category} : {$n}");
        }

        return self::SUCCESS;
    }

    public static function classify(GlossaryTerm $term): string
    {
        $text = self::normalize(
            ($term->definition_fr ?? '') . ' ' . ($term->definition_en ?? '') . ' ' . ($term->context_fr ?? '')
        );

        foreach (self::RULES as $category => $keywords) {
            foreach ($keywords as $keyword) {
                $pattern = '/(?<![a-z])' . preg_quote($keyword, '/') . '(?![a-z])/';
                if (preg_match($pattern, $text) === 1) {
                    return $category;
                }
            }
        }

        return 'general';
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ā' => 'a', 'ă' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ĕ' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i', 'ĭ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ō' => 'o', 'ŏ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ŭ' => 'u',
            'ç' => 'c', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae',
            '’' => "'", '‘' => "'",
        ]);

        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }
}
