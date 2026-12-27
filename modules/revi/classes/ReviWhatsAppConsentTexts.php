<?php
/**
 * 2007-2026 Revi.io
 *
 * @author    Revi.io <hola@revi.io>
 * @copyright 2007-2026 Revi.io
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Unica fuente del texto de la casilla de consentimiento de WhatsApp del checkout.
 *
 * Decision legal LEG-70 (02/11/2026). Pau aprobo los nueve textos el 16/12/2026 con revision
 * linguistica asistida por IA, sin revisores nativos (LEG-103); esa revision corrigio PL, DE, IT,
 * PT y NL sin cambiar el sentido. Estos textos pueden cambiar sin tocar la logica de ReviWhatsAppConsent. Un cambio
 * de sentido (finalidades, canal, numero de recordatorios, edad, mencion de Revi o del
 * comercio) exige subir TEXT_VERSION (wa-consent-v2...) y que UGC acepte la version nueva;
 * una correccion sin cambio de sentido conserva la version y cambia solo el hash.
 * [Comercio] = nombre de la tienda; [enlace] = URL de la informacion de privacidad;
 * [edad] = edad minima del consentimiento (MINIMUM_AGE, 16 en todos los paises).
 */
class ReviWhatsAppConsentTexts
{
    const TEXT_VERSION = 'wa-consent-v1';
    const FALLBACK_LANG = 'en';

    /** Edad minima unica del consentimiento, igual en todos los paises (S-28, 09/12/2026). */
    const MINIMUM_AGE = 16;

    /**
     * @return array<string, string> idioma del texto => texto con marcadores
     */
    public static function all()
    {
        return array(
            'es' => 'Quiero que [Comercio] me envíe por WhatsApp una invitación y, si no respondo, un recordatorio para valorar esta compra a través de Revi, y avisos sobre mi opinión si la publico. Tengo al menos [edad] años. Información sobre el tratamiento de mis datos: [enlace]. Puedo darme de baja en cualquier momento respondiendo STOP o con el botón del mensaje.',
            'en' => 'I want [Comercio] to send me, via WhatsApp, an invitation and, if I don\'t reply, one reminder to review this purchase through Revi, and notices about my review if I publish it. I am at least [edad] years old. Information on how my data is processed: [enlace]. I can opt out at any time by replying STOP or using the button in the message.',
            'fr' => 'Je souhaite que [Comercio] m\'envoie sur WhatsApp une invitation et, si je ne réponds pas, un rappel pour évaluer cet achat via Revi, ainsi que des notifications concernant mon avis si je le publie. J\'ai au moins [edad] ans. Informations sur le traitement de mes données : [enlace]. Je peux me désinscrire à tout moment en répondant STOP ou via le bouton du message.',
            'it' => 'Desidero che [Comercio] mi invii su WhatsApp un invito e, se non rispondo, un promemoria per valutare questo acquisto tramite Revi, nonché avvisi sulla mia recensione se la pubblico. Ho almeno [edad] anni. Informazioni sul trattamento dei miei dati: [enlace]. Posso annullare l\'iscrizione in qualsiasi momento rispondendo STOP o con il pulsante nel messaggio.',
            'de' => 'Ich möchte, dass [Comercio] mir per WhatsApp eine Einladung und, falls ich nicht antworte, eine Erinnerung zur Bewertung dieses Kaufs über Revi sendet, sowie Hinweise zu meiner Bewertung, falls ich sie veröffentliche. Ich bin mindestens [edad] Jahre alt. Informationen zur Verarbeitung meiner Daten: [enlace]. Ich kann jederzeit widerrufen, indem ich mit STOP antworte oder die Schaltfläche in der Nachricht nutze.',
            'pt' => 'Quero que [Comercio] me envie por WhatsApp um convite e, se eu não responder, um lembrete para avaliar esta compra através da Revi, e avisos sobre a minha avaliação se a publicar. Tenho pelo menos [edad] anos. Informações sobre o tratamento dos meus dados: [enlace]. Posso deixar de receber estas mensagens a qualquer momento, respondendo STOP ou através do botão da mensagem.',
            'nl' => 'Ik wil dat [Comercio] mij via WhatsApp een uitnodiging stuurt en, als ik niet reageer, één herinnering om deze aankoop te beoordelen via Revi, en berichten over mijn beoordeling als ik die publiceer. Ik ben minstens [edad] jaar oud. Informatie over de verwerking van mijn gegevens: [enlace]. Ik kan me op elk moment afmelden door met STOP te antwoorden of de knop in het bericht te gebruiken.',
            'ca' => 'Vull que [Comercio] m\'enviï per WhatsApp una invitació i, si no responc, un recordatori per valorar aquesta compra a través de Revi, i avisos sobre la meva opinió si la publico. Tinc almenys [edad] anys. Informació sobre el tractament de les meves dades: [enlace]. Puc donar-me de baixa en qualsevol moment responent STOP o amb el botó del missatge.',
            'pl' => 'Chcę, aby sklep [Comercio] wysłał mi przez WhatsApp zaproszenie oraz, jeśli nie odpowiem, jedno przypomnienie z prośbą o ocenę tego zakupu za pośrednictwem Revi, a także powiadomienia dotyczące mojej opinii, jeśli ją opublikuję. Mam co najmniej [edad] lat. Informacje o przetwarzaniu moich danych: [enlace]. W każdej chwili mogę zrezygnować, odpowiadając STOP lub używając przycisku w wiadomości.',
        );
    }

    /**
     * iso_code nativo de PrestaShop => idioma del texto. Las variantes regionales usan el
     * texto de su idioma base (br = pt-BR, qc = fr-CA, dh = de-CH; gb/us = en). Cualquier
     * otro idioma muestra el texto en ingles, y text_lang lo declara asi.
     *
     * @return array<string, string>
     */
    public static function languageMap()
    {
        return array(
            'es' => 'es',
            'en' => 'en', 'gb' => 'en', 'us' => 'en',
            'fr' => 'fr', 'qc' => 'fr',
            'it' => 'it',
            'de' => 'de', 'dh' => 'de',
            'pt' => 'pt', 'br' => 'pt',
            'nl' => 'nl',
            'ca' => 'ca',
            'pl' => 'pl',
        );
    }
}
