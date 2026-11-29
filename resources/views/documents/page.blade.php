{{-- Contenu personnalisable d'une page du site (Paramètres > E-mails, PDF et pages) ; $document : clé de la page.
     Les blocs du site reçoivent les variables de la vue qui inclut ce fichier. --}}
{!! app(\App\Documents\PageView::class)->render($document, get_defined_vars()) !!}
