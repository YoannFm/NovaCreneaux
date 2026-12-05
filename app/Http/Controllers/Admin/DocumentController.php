<?php

namespace App\Http\Controllers\Admin;

use App\Documents\Design;
use App\Documents\DocumentDesigns;
use App\Documents\DocumentPdf;
use App\Documents\DocumentRenderer;
use App\Documents\DocumentThemes;
use App\Documents\DocumentTransfer;
use App\Documents\DocumentTransferException;
use App\Documents\DocumentType;
use App\Documents\DocumentTypes;
use App\Documents\EditorSchema;
use App\Documents\PageView;
use App\Http\Controllers\Controller;
use App\Mail\DocumentPreviewMail;
use App\Models\DocumentTheme;
use App\Services\ActivityLogger;
use App\Services\PdfRenderer;
use App\Support\RequestText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin > Modeles : liste des e-mails et PDF personnalisables et editeur visuel (administrateurs : un modele part a
 * tous les comptes). Le modele voyage en JSON (champ `design`), normalise par Design avant tout rendu ou enregistrement.
 */
class DocumentController extends Controller
{
    /** Taille maximale du modele recu (JSON) */
    private const DESIGN_MAX_BYTES = 400_000;

    public function __construct(private DocumentTypes $types, private DocumentDesigns $designs, private DocumentRenderer $renderer) {}

    public function index()
    {
        return view('admin.documents.index', ['groups' => $this->types->grouped(), 'designs' => $this->designs]);
    }

    public function edit(string $document, DocumentThemes $themes)
    {
        $type = $this->type($document);

        return view('admin.documents.edit', [
            'type' => $type,
            'customized' => $this->designs->isCustomized($type),
            'config' => [
                'schema' => EditorSchema::for($type),
                'design' => $this->designs->design($type),
                'themes' => $themes->all($type->kind),
                'urls' => [
                    'preview' => route('admin.documents.preview', $document),
                    'save' => route('admin.documents.update', $document),
                    'test' => route('admin.documents.test', $document),
                    'pdf' => route('admin.documents.pdf', $document),
                    'applyAll' => route('admin.documents.apply-style', $document),
                    'themes' => route('admin.documents.themes.store', $document),
                    'images' => route('admin.document-images.index'),
                    'export' => route('admin.documents.export', $document),
                    'import' => route('admin.documents.import', $document),
                ],
            ],
        ]);
    }

    /** Rendu du modele en cours : `edit` pour le canevas, `final` pour l'apercu avec les exemples. */
    public function preview(Request $request, string $document, PageView $pages): JsonResponse
    {
        $type = $this->type($document);
        $design = $this->design($request, $type);
        $mode = RequestText::get($request, 'mode') === DocumentRenderer::FINAL ? DocumentRenderer::FINAL : DocumentRenderer::EDIT;
        $html = $type->page !== null
            ? $pages->preview($type, $design, $mode) // page du site : la vraie page, dans son gabarit, avec le modele en cours
            : $this->renderer->render($type, $design, $type->sample(), $mode);

        return response()->json(['html' => $this->inert($html)]);
    }

    /** Le rendu de l'editeur n'est qu'un visuel : preview.js y neutralise liens et formulaires. */
    private function inert(string $html): string
    {
        $script = '<script src="' . e(asset('assets/documents/preview.js')) . '"></script>';
        $end = strripos($html, '</body>');

        return $end === false ? $html . $script : substr_replace($html, $script, $end, 0);
    }

    public function update(Request $request, string $document): JsonResponse
    {
        $type = $this->type($document);

        return response()->json(['design' => $this->designs->save($type, $this->design($request, $type)), 'message' => 'Modèle enregistré.']);
    }

    public function destroy(string $document): RedirectResponse
    {
        $this->designs->reset($this->type($document));

        return redirect()->route('admin.documents.edit', $document)->with('success', 'Le modèle d\'origine est rétabli.');
    }

    /** PDF du modele en cours (pas encore enregistre) avec les exemples, affiche dans le navigateur. */
    public function pdf(Request $request, string $document, DocumentPdf $pdf): Response
    {
        $type = $this->type($document);
        abort_unless($type->kind === DocumentType::PDF, 404);

        return PdfRenderer::response($pdf->fromDesign($type, $this->design($request, $type), $type->sample()), 'apercu.pdf', inline: true);
    }

    /** Envoie le modele en cours, avec les exemples, a l'administrateur connecte. */
    public function test(Request $request, string $document): JsonResponse
    {
        $type = $this->type($document);
        abort_unless($type->kind === DocumentType::MAIL, 404);
        $design = $this->design($request, $type);
        $sample = $type->sample();
        try {
            Mail::to($request->user()->email)->send(new DocumentPreviewMail($this->renderer->subject($design, $sample), $this->renderer->render($type, $design, $sample)));
        } catch (\Throwable $e) {
            Log::warning('E-mail d\'essai de modèle non envoyé', ['type' => $type->key, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'L\'e-mail n\'a pas pu être envoyé : vérifiez Paramètres > E-mail.'], 422);
        }

        return response()->json(['message' => 'E-mail d\'essai envoyé à ' . $request->user()->email . '.']);
    }

    /** Telecharge le modele en cours (pas forcement enregistre) et ses images, pour l'importer ailleurs. */
    public function export(Request $request, string $document, DocumentTransfer $transfer): Response
    {
        $type = $this->type($document);
        $file = $transfer->export($type, $this->design($request, $type));
        ActivityLogger::log('Modèle exporté', $type->label);

        return response(json_encode($file, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="modele-' . str_replace('.', '-', $type->key) . '.json"',
        ]);
    }

    /** Lit un fichier exporte et rend le modele a l'editeur : il n'est enregistre que par « Enregistrer ». */
    public function import(Request $request, string $document, DocumentTransfer $transfer): JsonResponse
    {
        $type = $this->type($document);
        // Reponse JSON pour l'editeur (le site ne repond en JSON a une erreur de validation que pour l'API)
        $validator = Validator::make($request->all(), ['file' => 'required|file|max:' . DocumentTransfer::MAX_FILE_KILOBYTES], [], ['file' => 'fichier']);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        try {
            $result = $transfer->import($type, (string) file_get_contents($request->file('file')->getRealPath()));
        } catch (DocumentTransferException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        ActivityLogger::log('Modèle importé (à enregistrer)', $type->label);

        return response()->json($result);
    }

    /** Donne le style du modele en cours a tous les documents du meme genre (e-mails ou PDF). */
    public function applyStyle(Request $request, string $document): JsonResponse
    {
        $type = $this->type($document);
        $count = $this->designs->applyStyleToAll($type->kind, $this->design($request, $type)['style']);

        return response()->json(['message' => "Apparence donnée à {$count} modèles (leur contenu et leur mise en page ne changent pas)."]);
    }

    public function storeTheme(Request $request, string $document, DocumentThemes $themes): JsonResponse
    {
        $type = $this->type($document);
        $name = trim(RequestText::get($request, 'name'));
        if ($name === '' || mb_strlen($name) > DocumentThemes::NAME_MAX) {
            return response()->json(['message' => 'Donnez un nom au thème (' . DocumentThemes::NAME_MAX . ' caractères au plus).'], 422);
        }
        if ($themes->save($name, $type, $this->design($request, $type)['style']) === null) {
            return response()->json(['message' => 'Trop de thèmes enregistrés : supprimez-en un d\'abord.'], 422);
        }

        return response()->json(['message' => "Thème « {$name} » enregistré.", 'themes' => $themes->all($type->kind)]);
    }

    public function destroyTheme(string $document, DocumentTheme $theme, DocumentThemes $themes): JsonResponse
    {
        $type = $this->type($document);
        $themes->delete($theme);

        return response()->json(['message' => 'Thème supprimé.', 'themes' => $themes->all($type->kind)]);
    }

    private function type(string $key): DocumentType
    {
        return $this->types->get($key) ?? abort(404);
    }

    /** Modele recu en JSON, normalise ; un contenu illisible ou trop gros est refuse. */
    private function design(Request $request, DocumentType $type): array
    {
        $json = RequestText::get($request, 'design');
        $raw = strlen($json) <= self::DESIGN_MAX_BYTES ? json_decode($json, true) : null;
        abort_unless(is_array($raw), 422, 'Modèle illisible.');

        return Design::normalize($raw, $type);
    }
}
