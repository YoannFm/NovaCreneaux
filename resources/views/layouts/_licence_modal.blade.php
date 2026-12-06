{{--
    Fenetre « Licence MIT » du pied de page (site et administration). Le texte est la copie de LICENSE livree dans
    public/assets/vendor/licenses : le fichier LICENSE de la racine n'est pas dans l'archive des mises a jour
    (PathPolicy), si bien qu'un site gardait le texte de sa premiere installation, ou rien du tout.
--}}
<div id="licence-modal"
     style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.65);
            align-items:center;justify-content:center;padding:1rem;"
     onclick="if(event.target===this)this.style.display='none'">
    <div style="background:var(--card-bg);border:1px solid rgba(255,255,255,.1);border-radius:10px;
                max-width:580px;width:100%;max-height:85vh;display:flex;flex-direction:column;
                box-shadow:0 20px 60px rgba(0,0,0,.5);">
        <div style="padding:1.1rem 1.4rem;border-bottom:1px solid rgba(255,255,255,.07);
                    display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
            <span style="font-weight:700;font-size:1rem;color:var(--text-primary);">
                <i class="bi bi-file-earmark-text me-2" style="color:var(--accent-text);"></i>Licence
            </span>
            <button onclick="document.getElementById('licence-modal').style.display='none'"
                    style="background:none;border:none;font-size:1.2rem;cursor:pointer;
                           color:var(--text-muted);line-height:1;">&times;</button>
        </div>
        <div style="padding:1.4rem;overflow-y:auto;font-family:monospace;font-size:.78rem;
                    line-height:1.7;color:var(--text-primary);white-space:pre-wrap;">{{ file_get_contents(public_path('assets/vendor/licenses/novacreneaux.txt')) }}</div>
    </div>
</div>
