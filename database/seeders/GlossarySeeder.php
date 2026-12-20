<?php

namespace Database\Seeders;

use App\Models\GlossaryTerm;
use Illuminate\Database\Seeder;

class GlossarySeeder extends Seeder
{
    public function run(): void
    {
        // Terme, prononciation, définition FR/EN, contexte FR/EN, catégorie, exemple FR/EN.
        $terms = [
            ['Kouabo', 'kou-a-bo', 'Bienvenue', 'Welcome', 'Mot d\'accueil chaleureux pour recevoir un visiteur dans un atelier, une maison ou un marché.', 'Warm welcoming word for receiving a visitor in a workshop, a home or a market.', 'greeting', '« Kouabo ! » — Bienvenue dans mon atelier de poterie.', '“Kouabo!” — Welcome to my pottery workshop.'],
            ['Awanu', 'a-wa-nu', 'Merci', 'Thank you', 'Pour remercier chaleureusement, avec le sourire.', 'To thank someone warmly, with a smile.', 'greeting', '« Awanu tawun ! » — Merci beaucoup pour le canari.', '“Awanu tawun!” — Thank you very much for the clay pot.'],
            ['Ayɔɔ', 'a-yɔ', 'Bonne journée', 'Good day', 'Souhait de belle journée du matin au soir.', 'Wishing someone a good day from morning to evening.', 'greeting', '« Ayɔɔ ! » en arrivant à l\'atelier le matin.', '“Ayɔɔ!” when arriving at the workshop in the morning.'],
            ['Kú dó ?', 'ku-do', 'Comment vas-tu ?', 'How are you?', 'Question amicale posée à une personne que l\'on connaît.', 'Friendly question asked to someone familiar.', 'greeting', '« Kú dó ? » — Comment vas-tu ce matin ?', '“Kú dó?” — How are you this morning?'],
            ['Ɖokù ɖè', 'djo-ku-dè', 'Ça va bien', 'I am fine', 'Réponse polie et rassurante à une salutation.', 'Polite, reassuring answer to a greeting.', 'greeting', '« Ɖokù ɖè, awanu. » — Ça va bien, merci.', '“Ɖokù ɖè, awanu.” — I am fine, thank you.'],
            ['Nabi ?', 'na-bi', 'Combien ça coûte ?', 'How much does it cost?', 'La question essentielle au marché, avant d\'acheter.', 'The essential question at the market, before buying.', 'commerce', '« Nabi ? » en tenant l\'objet convoité.', '“Nabi?” while holding the item you want.'],
            ['Xwè', 'xwè', 'Argent / monnaie', 'Money', 'Au marché comme à l\'atelier, pour parler prix et paiement.', 'At the market and in the workshop, to talk about price and payment.', 'commerce', 'Payer en xwè (Mobile Money accepté dans de nombreux ateliers).', 'Paying in xwè (Mobile Money accepted in many workshops).'],
            ['Dó bǐ', 'do-bi', 'Tout / le tout', 'Everything / all of it', 'Pour demander le prix du lot entier ou conclure une affaire.', 'To ask for the price of the whole lot or close a deal.', 'commerce', '« Dó bǐ » — pour les deux pièces ensemble.', '“Dó bǐ” — for both pieces together.'],
            ['Alɔnuzɔ', 'a-lɔ-nu-zɔ', 'Artisanat', 'Handicraft', 'Le mot qui désigne l\'ensemble des savoir-faire manuels.', 'The word for all manual crafts.', 'craft', 'L\'alɔnuzɔ de Porto-Novo, entre lagune et ateliers.', 'Porto-Novo\'s alɔnuzɔ, between lagoon and workshops.'],
            ['Agbádò', 'a-gba-do', 'Terre / argile', 'Earth / clay', 'La matière première du potier, prise au bord de la lagune.', 'The potter\'s raw material, dug by the lagoon.', 'craft', 'L\'agbádò bien malaxé donne naissance au canari.', 'Well-kneaded agbádò gives birth to the clay pot.'],
            ['Ayikun', 'a-yi-kun', 'L\'argile qui se travaille', 'Clay that is worked', 'Le mot de l\'atelier de Koffi, dans l\'histoire du canari.', 'The word of Koffi\'s workshop, in the clay pot story.', 'craft', 'Première scène : Koffi malaxe l\'ayikun à l\'aube.', 'First scene: Koffi kneads the ayikun at dawn.'],
            ['Zɛn', 'zɛn', 'Canari / pot en argile', 'Clay pot', 'Le récipient emblématique des potières de Porto-Novo.', 'The emblematic vessel of Porto-Novo\'s women potters.', 'craft', 'Un zɛn bien cuit chante quand on le frappe du doigt.', 'A well-fired zɛn rings when tapped with a finger.'],
            ['Fìfá', 'fi-fa', 'Terre glaise', 'Clay', 'Argile fine et souple, prête à être modelée.', 'Fine, supple clay, ready to be shaped.', 'craft', 'La fìfá se lisse au doigt, anneau après anneau.', 'Fìfá is smoothed by hand, coil after coil.'],
            ['Kpo', 'kpo', 'Façonner, modeler', 'To shape, to model', 'Le geste du potier qui monte le canari en colombins.', 'The potter\'s gesture of coiling up the pot.', 'craft', '« Kpo » : façonner avant de cuire.', '“Kpo”: shaping before firing.'],
            ['Ina', 'i-na', 'Le feu', 'Fire', 'Le feu du four qui transforme la terre en céramique.', 'The kiln fire that turns clay into ceramic.', 'craft', 'L\'ina révèle le canari : de la terre vers la flamme.', 'Ina reveals the pot: from earth to flame.'],
            ['Kanvo', 'kan-vo', 'Tissu tissé à la main', 'Hand-woven cloth', 'Le pagne tissé des tisserands, aux motifs codés.', 'Weavers\' cloth with coded patterns.', 'craft', 'Le kanvo indigo, pièce maîtresse de l\'atelier.', 'Indigo kanvo, the workshop\'s centerpiece.'],
            ['Ganví', 'gan-vi', 'Métier à tisser', 'Loom', 'L\'outil du tisserand, aux fils tendus et à la navette.', 'The weaver\'s tool, with stretched threads and shuttle.', 'craft', 'Le ganví chante au rythme des fils qui s\'entrecroisent.', 'The ganví sings to the rhythm of crossing threads.'],
            ['Xwé', 'xwé', 'Maison / atelier', 'House / workshop', 'Le lieu de vie comme le lieu de travail de l\'artisan.', 'Both the artisan\'s home and workplace.', 'place', '« Xwé mɛ » — à la maison, donc à l\'atelier.', '“Xwé mɛ” — at home, hence at the workshop.'],
        ];

        foreach ($terms as $i => [$term, $pron, $defFr, $defEn, $ctxFr, $ctxEn, $cat, $exFr, $exEn]) {
            GlossaryTerm::updateOrCreate(
                ['local_term' => $term, 'language' => 'fon'],
                [
                    'pronunciation' => $pron,
                    'definition_fr' => $defFr,
                    'definition_en' => $defEn,
                    'context_fr' => $ctxFr,
                    'context_en' => $ctxEn,
                    'category' => $cat,
                    'example_fr' => $exFr,
                    'example_en' => $exEn,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
