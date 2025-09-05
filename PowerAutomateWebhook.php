<?php 
class PowerAutomateWebhookPlugin extends MantisPlugin {

    public $name;
    public $description;
    public $version;
    public $requires;
    public $author;
    public $contact;

    function register() {
        $this->name        = 'Power Automate Webhook';
        $this->description = 'Envoie les tickets nouvellement créés vers Power Automate';
        $this->version     = '1.0';
        $this->requires    = array('MantisCore' => '2.27.1');
        $this->author      = 'administrator';
        $this->contact     = 'bouchaalayesmine465@gmail.com';
    }

    function hooks() {
        return array(
            'EVENT_REPORT_BUG' => 'send_to_powerautomate'
        );
    }

    function send_to_powerautomate($p_event, $p_bug_data) {
        $bug_id = $p_bug_data->id;

        // Charger les informations principales du ticket
        $ticket = bug_get($bug_id, true);

        // Récupérer la catégorie (id + nom)
        $t_category = category_get_row($ticket->category_id);

        // Construire les données à envoyer
        $data = [
            "id"          => $ticket->id,
            "summary"     => $ticket->summary,
            "description" => $ticket->description,
            "category"    => array(
                "id"   => $t_category['id'],
                "name" => $t_category['name']
            )
        ];

        // URL de ton flux Power Automate
        $webhook_url = "https://prod-192.westeurope.logic.azure.com:443/workflows/155e3900f1c5417cb4d7ca8c311e4b10/triggers/manual/paths/invoke?api-version=2016-06-01&sp=%2Ftriggers%2Fmanual%2Frun&sv=1.0&sig=7YBKOc39d59pw7dGcBlLNAnse8He4Daj0fdrnnHbBVM";

        // Envoi via cURL avec header Content-Type
        $ch = curl_init($webhook_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);

        if ($response === false) {
            log_event(LOG_EMAIL, 'Erreur envoi webhook Power Automate: ' . curl_error($ch));
        } else {
            log_event(LOG_EMAIL, 'Webhook envoyé avec succès vers Power Automate: ' . json_encode($data));
        }

        curl_close($ch);
    }
}
?>
