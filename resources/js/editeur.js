/**
 * Éditeur de texte riche du backoffice (TipTap), pour <x-admin.editeur>.
 *
 * Entrée Vite séparée : chargée seulement sur les pages qui affichent un éditeur,
 * le site public (app.js) n'embarque pas TipTap.
 *
 * Le HTML est recopié à chaque modification dans la zone de texte d'origine
 * ([data-editeur-source]), masquée : c'est elle qui est envoyée avec le formulaire.
 * Tant que l'on ne touche pas au texte, sa valeur reste celle du serveur
 * (une ancienne description en texte brut n'est pas réécrite pour rien).
 */
import { Editor, Extension } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Placeholder } from '@tiptap/extensions';
import '../css/editeur.css';

const MAC = /Mac|iPhone|iPad/i.test(navigator.userAgentData?.platform || navigator.platform || navigator.userAgent);
const PROTOCOLES = /^(https?:\/\/|mailto:|tel:)/i;

const echapper = (texte) =>
    texte.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

/**
 * Valeur enregistrée → HTML de l'éditeur. Les anciennes descriptions en texte brut
 * deviennent des paragraphes : ligne vide = nouveau paragraphe, retour simple = <br>.
 */
function versHtml(valeur) {
    const texte = String(valeur ?? '').replace(/\r\n?/g, '\n').trim();

    if (texte === '' || /<\/?[a-z][a-z0-9]*\b[^>]*>/i.test(texte)) {
        return texte;
    }

    return texte
        .split(/\n[ \t]*\n\s*/)
        .map((bloc) => `<p>${echapper(bloc).replace(/\n/g, '<br>')}</p>`)
        .join('');
}

/** Adresse saisie → lien accepté (http, https, mailto, tel) ; '' = retirer ; null = refusée. */
function normaliserLien(saisie) {
    const v = saisie.trim();

    if (v === '') return '';
    if (/^tel:/i.test(v)) return `tel:${v.slice(4).replace(/[^\d+]/g, '')}`;
    if (PROTOCOLES.test(v)) return /\s/.test(v) ? null : v;
    if (/^[^\s@/]+@[^\s@/]+\.[a-z]{2,}$/i.test(v)) return `mailto:${v}`;
    if (/^\+?[\d\s().-]{8,}$/.test(v)) return `tel:${v.replace(/[^\d+]/g, '')}`;
    if (/^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}([/?#]\S*)?$/i.test(v)) return `https://${v}`;

    return null;
}

/** « Mod+Shift+Z » → texte de l'info-bulle et valeur aria-keyshortcuts, selon la plateforme. */
function raccourci(combinaison) {
    const touches = combinaison.split('+');
    const affiche = touches
        .map((t) => (t === 'Mod' ? (MAC ? '⌘' : 'Ctrl') : t === 'Alt' && MAC ? '⌥' : t === 'Shift' && MAC ? '⇧' : t))
        .join(MAC ? '' : '+');
    const aria = touches.map((t) => (t === 'Mod' ? (MAC ? 'Meta' : 'Control') : t)).join('+');

    return { affiche, aria };
}

function monter(racine) {
    const source = racine.querySelector('[data-editeur-source]');
    const zone = racine.querySelector('[data-editeur-zone]');
    const barre = racine.querySelector('[data-editeur-barre]');
    const cadre = racine.querySelector('[data-editeur-cadre]');
    const label = racine.querySelector('label');
    const boutons = [...barre.querySelectorAll('button[data-commande]')];

    if (!source || !zone || racine.dataset.editeurPret) return;
    racine.dataset.editeurPret = '1';

    let editeur;

    const demanderLien = () => {
        const actuel = editeur.getAttributes('link').href || '';
        const saisie = window.prompt(
            'Adresse du lien : site web (https://…), e-mail ou numéro de téléphone.\nLaissez vide pour retirer le lien.',
            actuel,
        );

        if (saisie === null) {
            editeur.commands.focus();
            return;
        }

        const href = normaliserLien(saisie);

        if (href === '') {
            editeur.chain().focus().extendMarkRange('link').unsetLink().run();
        } else if (href === null) {
            window.alert('Adresse non reconnue. Indiquez une adresse web (https://www.exemple.ci), un e-mail ou un numéro de téléphone.');
            editeur.commands.focus();
        } else if (editeur.state.selection.empty && !editeur.isActive('link')) {
            // Rien de sélectionné : l'adresse devient le texte du lien.
            const texte = saisie.trim().replace(/^(mailto|tel):/i, '');
            editeur
                .chain()
                .focus()
                .insertContent({ type: 'text', text: texte, marks: [{ type: 'link', attrs: { href } }] })
                .unsetMark('link')
                .run();
        } else {
            editeur.chain().focus().extendMarkRange('link').setLink({ href }).run();
        }
    };

    const actions = {
        gras: (c) => c.toggleBold(),
        italique: (c) => c.toggleItalic(),
        souligne: (c) => c.toggleUnderline(),
        titre: (c) => c.toggleHeading({ level: 2 }),
        'sous-titre': (c) => c.toggleHeading({ level: 3 }),
        puces: (c) => c.toggleBulletList(),
        numeros: (c) => c.toggleOrderedList(),
        effacer: (c) => c.unsetAllMarks().clearNodes(),
        annuler: (c) => c.undo(),
        retablir: (c) => c.redo(),
    };

    const actifs = {
        gras: () => editeur.isActive('bold'),
        italique: () => editeur.isActive('italic'),
        souligne: () => editeur.isActive('underline'),
        titre: () => editeur.isActive('heading', { level: 2 }),
        'sous-titre': () => editeur.isActive('heading', { level: 3 }),
        puces: () => editeur.isActive('bulletList'),
        numeros: () => editeur.isActive('orderedList'),
        lien: () => editeur.isActive('link'),
    };

    const indisponibles = {
        annuler: () => !editeur.can().undo(),
        retablir: () => !editeur.can().redo(),
    };

    const majBarre = () => {
        boutons.forEach((b) => {
            const commande = b.dataset.commande;
            if (actifs[commande]) b.setAttribute('aria-pressed', String(actifs[commande]()));
            if (indisponibles[commande]) b.setAttribute('aria-disabled', String(indisponibles[commande]()));
        });
    };

    // Raccourcis propres à Pratik : Ctrl/⌘+K pour le lien, Alt+F10 pour atteindre la barre d'outils.
    const Raccourcis = Extension.create({
        name: 'raccourcisPratik',
        addKeyboardShortcuts() {
            return {
                'Mod-k': () => {
                    demanderLien();
                    return true;
                },
                'Alt-F10': () => {
                    (boutons.find((b) => b.tabIndex === 0) || boutons[0]).focus();
                    return true;
                },
            };
        },
    });

    const attributs = {
        class: 'editeur-contenu',
        role: 'textbox',
        'aria-multiline': 'true',
        spellcheck: 'true',
        lang: document.documentElement.lang || 'fr',
    };
    if (label?.id) attributs['aria-labelledby'] = label.id;
    else attributs['aria-label'] = 'Texte';
    if (source.getAttribute('aria-describedby')) attributs['aria-describedby'] = source.getAttribute('aria-describedby');

    editeur = new Editor({
        element: zone,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                // Le site n'affiche pas ces éléments (retirés au nettoyage) : on ne les propose pas.
                code: false,
                codeBlock: false,
                horizontalRule: false,
                strike: false,
                link: {
                    openOnClick: false,
                    enableClickSelection: true,
                    autolink: true,
                    linkOnPaste: true,
                    defaultProtocol: 'https',
                    // target / rel sont ajoutés par le serveur à l'affichage (HtmlPropre).
                    HTMLAttributes: { target: null, rel: null, class: null },
                    isAllowedUri: (url) => PROTOCOLES.test(String(url ?? '').trim()),
                },
            }),
            Placeholder.configure({ placeholder: source.dataset.placeholder || '' }),
            Raccourcis,
        ],
        content: versHtml(source.value),
        editorProps: { attributes: attributs },
        onUpdate: ({ editor }) => {
            source.value = editor.isEmpty ? '' : editor.getHTML();
        },
        onTransaction: majBarre,
    });

    // Barre d'outils : un seul arrêt de tabulation, flèches gauche/droite pour passer d'un bouton à l'autre.
    const placer = (bouton) => {
        boutons.forEach((b) => (b.tabIndex = b === bouton ? 0 : -1));
        bouton.focus();
    };
    boutons[0].tabIndex = 0;

    boutons.forEach((b) => {
        if (b.dataset.raccourci) {
            const { affiche, aria } = raccourci(b.dataset.raccourci);
            b.title = `${b.getAttribute('aria-label')} (${affiche})`;
            b.setAttribute('aria-keyshortcuts', aria);
        }
    });

    // Un clic sur un bouton ne doit pas faire perdre la sélection du texte.
    barre.addEventListener('mousedown', (e) => {
        if (e.target.closest('button')) e.preventDefault();
    });

    barre.addEventListener('click', (e) => {
        const bouton = e.target.closest('button[data-commande]');
        if (!bouton || bouton.getAttribute('aria-disabled') === 'true') return;

        const commande = bouton.dataset.commande;
        boutons.forEach((b) => (b.tabIndex = b === bouton ? 0 : -1));

        if (commande === 'lien') {
            demanderLien();
        } else {
            actions[commande](editeur.chain().focus()).run();
        }
    });

    barre.addEventListener('keydown', (e) => {
        const i = boutons.indexOf(document.activeElement);
        if (i === -1) return;

        const cibles = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: boutons.length - 1 };
        if (e.key in cibles) {
            e.preventDefault();
            placer(boutons[(cibles[e.key] + boutons.length) % boutons.length]);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            editeur.commands.focus();
        }
    });

    // Le libellé pointe vers la zone de texte masquée : un clic dessus place le curseur dans l'éditeur.
    label?.addEventListener('click', (e) => {
        e.preventDefault();
        editeur.commands.focus();
    });

    source.hidden = true;
    source.tabIndex = -1;
    barre.hidden = false;
    cadre.classList.add('editeur--pret');
    majBarre();
}

document.querySelectorAll('[data-editeur]').forEach(monter);
