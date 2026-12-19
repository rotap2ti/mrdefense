<?php
// Administrative editor for the static HTTP error page files.
if (!defined('ABSPATH')) { exit; }

add_action('admin_post_rpmrdef_block_pages_action', 'rpmrdef_handle_block_pages_action');

function rpmrdef_handle_block_pages_action(): void
{
    if (!current_user_can('manage_options')) { wp_die('Acesso negado.', '', ['response' => 403]); }
    check_admin_referer('rpmrdef_block_pages');
    $operation = isset($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
    $selected = isset($_POST['codes']) && is_array($_POST['codes']) ? array_map('absint', wp_unslash($_POST['codes'])) : [];
    $directory = realpath(rpmrdef_block_page_directory());
    if ($directory === false) { wp_die('Diretório de páginas indisponível.'); }

    if ($operation === 'save') {
        $code = isset($_POST['code']) ? absint($_POST['code']) : 0;
        $content = isset($_POST['content']) ? (string) wp_unslash($_POST['content']) : '';
        if (!in_array($code, rpmrdef_block_page_codes(), true) || strlen($content) > 131072
            || !preg_match('/<!doctype\s+html\b/i', $content) || !preg_match('/<html\b/i', $content)
            || preg_match('~<\s*/?\s*(?:script|form|input|iframe|frame|object|embed|applet|style)\b|<\?(?:php|=)?|\bon[a-z]+\s*=|\bstyle\s*=|javascript\s*:|<meta\b[^>]*http-equiv\s*=\s*["\']?refresh~i', $content)) {
            wp_die('Código ou conteúdo HTML inválido.');
        }
        $path = rpmrdef_block_page_path($code);
        if ($path === null || is_link($path) || (file_exists($path) && realpath($path) !== $directory . DIRECTORY_SEPARATOR . $code . '.html')) {
            wp_die('Caminho de arquivo inválido.');
        }
        $is_new = !file_exists($path);
        $tmp = $directory . DIRECTORY_SEPARATOR . '.' . $code . '.' . wp_generate_password(12, false, false) . '.tmp';
        if (file_put_contents($tmp, $content, LOCK_EX) === false || !rename($tmp, $path)) {
            if (file_exists($tmp)) { unlink($tmp); }
            wp_die('Não foi possível salvar a página.');
        }
        @chmod($path, 0644);
        rpmrdef_block_page_audit($is_new ? 'create' : 'edit', $code);
        $selected = [$code];
    } elseif (in_array($operation, ['delete', 'restore'], true)) {
        foreach (array_unique($selected) as $code) {
            if (!in_array($code, rpmrdef_block_page_codes(), true)) { continue; }
            $path = rpmrdef_block_page_path($code);
            $default = rpmrdef_block_page_path($code, true);
            if ($path === null || $default === null) { continue; }
            $candidate = realpath($path);
            if ($operation === 'delete') {
                if ($candidate !== false && dirname($candidate) === $directory && !is_link($path) && is_file($candidate) && unlink($candidate)) {
                    rpmrdef_block_page_audit('delete', $code);
                }
            } elseif (is_file($default) && is_readable($default) && !is_link($default)) {
                $default_real = realpath($default);
                if ($default_real !== false && dirname($default_real) === realpath($directory . DIRECTORY_SEPARATOR . 'defaults')) {
                    $bytes = file_get_contents($default_real);
                    if ($bytes !== false) {
                        $tmp = $directory . DIRECTORY_SEPARATOR . '.' . $code . '.' . wp_generate_password(12, false, false) . '.tmp';
                        if (file_put_contents($tmp, $bytes, LOCK_EX) !== false && rename($tmp, $path)) {
                            @chmod($path, 0644);
                            rpmrdef_block_page_audit('restore', $code);
                        } elseif (file_exists($tmp)) {
                            unlink($tmp);
                        }
                    }
                }
            }
        }
    }
    $url = add_query_arg(['page' => 'mrdef-block-pages', 'updated' => $operation], admin_url('admin.php'));
    wp_safe_redirect($url);
    exit;
}

function rpmrdef_render_block_pages_admin(): void
{
    if (!current_user_can('manage_options')) { return; }
<<<<<<< HEAD
    $codes = mrdef_block_page_codes();
    echo '<div class="wrap mrdef-block-pages"><header class="mrdef-page-hero"><span class="mrdef-page-eyebrow">RESPOSTAS E MODELOS HTTP</span><h1>Páginas de bloqueio HTTP</h1><p>Visualize, edite, exclua ou restaure páginas de erro.</p></header>';
    if (isset($_GET['updated'])) { echo '<div class="notice notice-success"><p>Operação concluída.</p></div>'; }
=======
    $codes = rpmrdef_block_page_codes();
    $edit_code = isset($_GET['edit']) ? absint($_GET['edit']) : 0;
    $preview_code = isset($_GET['preview']) ? absint($_GET['preview']) : 0;
    echo '<div class="wrap mrdef-block-pages"><header class="mrdef-page-hero"><span class="mrdef-page-eyebrow">RESPOSTAS E MODELOS HTTP</span><h1>Páginas de bloqueio HTTP</h1><p>Visualize, edite, exclua ou restaure páginas de erro.</p></header>';
    if (isset($_GET['updated'])) { echo '<div class="notice notice-success"><p>Operação concluída.</p></div>'; }
    if (in_array($preview_code, $codes, true)) {
        $preview_path = rpmrdef_block_page_path($preview_code);
        $preview_content = $preview_path !== null && is_file($preview_path) && is_readable($preview_path) && !is_link($preview_path) ? file_get_contents($preview_path) : false;
        if ($preview_content === false) {
            $preview_path = rpmrdef_block_page_path($preview_code, true);
            $preview_content = $preview_path !== null && is_file($preview_path) && is_readable($preview_path) && !is_link($preview_path) ? file_get_contents($preview_path) : '';
            echo '<div class="notice notice-warning"><p>Arquivo personalizado ausente ou indisponível; exibindo o modelo padrão.</p></div>';
        }
        echo '<h2>Prévia da página HTTP ' . esc_html((string) $preview_code) . '</h2>';
        echo '<p>Esta prévia é exibida em um quadro isolado e não altera a resposta do site.</p>';
        echo '<iframe title="Prévia da página de bloqueio HTTP ' . esc_attr((string) $preview_code) . '" sandbox="" style="display:block;width:100%;height:700px;background:#fff;border:1px solid #c3c4c7" srcdoc="' . esc_attr(is_string($preview_content) ? $preview_content : '') . '"></iframe>';
        echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=mrdef-block-pages')) . '">Voltar à lista</a></p>';
    }
    if (in_array($edit_code, $codes, true)) {
        $path = rpmrdef_block_page_path($edit_code);
        $content = $path !== null && is_file($path) && is_readable($path) && !is_link($path) && filesize($path) <= 131072 ? file_get_contents($path) : '';
        echo '<h2>Editar HTTP ' . esc_html((string) $edit_code) . '</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('rpmrdef_block_pages');
        echo '<input type="hidden" name="action" value="rpmrdef_block_pages_action"><input type="hidden" name="operation" value="save"><input type="hidden" name="code" value="' . esc_attr((string) $edit_code) . '">';
        echo '<textarea name="content" rows="28" class="large-text code" spellcheck="false">' . esc_textarea(is_string($content) ? $content : '') . '</textarea><p class="description">HTML até 128 KiB. PHP, scripts, formulários, campos e handlers inline são recusados.</p><p><button class="button button-primary">Salvar página</button> <a class="button" href="' . esc_url(admin_url('admin.php?page=mrdef-block-pages')) . '">Voltar</a></p></form>';
    }
>>>>>>> 93ca8b4 (Ajuste de js)
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('rpmrdef_block_pages');
    echo '<input type="hidden" name="action" value="rpmrdef_block_pages_action"><table class="widefat striped"><thead><tr><th class="check-column"><input type="checkbox" aria-label="Selecionar todos"></th><th>Código HTTP</th><th>Arquivo</th><th>Estado</th><th>Ações</th></tr></thead><tbody>';
    foreach ($codes as $code) {
        $path = rpmrdef_block_page_path($code);
        $exists = $path !== null && is_file($path) && !is_link($path);
        $readable = $exists && is_readable($path);
        $model_content = $readable && filesize($path) <= 131072 ? file_get_contents($path) : '';
        if (!$exists || !is_string($model_content) || $model_content === '') {
            $default_path = mrdef_block_page_path($code, true);
            $model_content = $default_path !== null && is_file($default_path) && is_readable($default_path) ? (string) file_get_contents($default_path) : '';
        }
        echo '<tr><th class="check-column"><input type="checkbox" name="codes[]" value="' . esc_attr((string) $code) . '"></th><td>' . esc_html((string) $code) . '</td><td>' . esc_html($code . '.html') . '</td><td>' . esc_html(!$exists ? 'Ausente' : ($readable ? 'Disponível' : 'Sem permissão de leitura')) . '</td><td><button type="button" class="button-link mrdef-template-open" data-mode="preview" data-code="' . esc_attr((string) $code) . '" data-content="' . esc_attr($model_content) . '">Visualizar</button> | <button type="button" class="button-link mrdef-template-open" data-mode="edit" data-code="' . esc_attr((string) $code) . '" data-content="' . esc_attr($model_content) . '">Editar</button></td></tr>';
    }
    echo '</tbody></table><p><label for="mrdef-block-operation">Com seleção:</label> <select id="mrdef-block-operation" name="operation"><option value="delete">Excluir</option><option value="restore">Restaurar modelo padrão</option></select> <button class="button">Aplicar</button></p></form>';
    echo '<div class="mrdef-template-modal" hidden role="dialog" aria-modal="true" aria-labelledby="mrdef-template-title"><div class="mrdef-template-modal__panel"><div class="mrdef-template-modal__header"><h2 id="mrdef-template-title"></h2><button type="button" class="button-link mrdef-template-close" aria-label="Fechar">×</button></div><div class="mrdef-template-modal__body"></div><div class="mrdef-template-modal__footer"><button type="button" class="button mrdef-template-refresh">Atualizar prévia</button><button type="button" class="button mrdef-template-close">Fechar</button></div></div></div>';
    echo '<script>(function(){var modal=document.querySelector(".mrdef-template-modal"),body=modal&&modal.querySelector(".mrdef-template-modal__body"),title=modal&&modal.querySelector("#mrdef-template-title"),frame=null,editor=null; if(!modal)return; function update(){if(frame&&editor)frame.srcdoc=editor.value; else if(frame){var src=frame.getAttribute("data-template");frame.srcdoc=src;}} document.addEventListener("click",function(e){var open=e.target.closest(".mrdef-template-open"); if(open){e.preventDefault();var code=open.dataset.code,content=open.dataset.content||"",mode=open.dataset.mode;body.innerHTML="";frame=null;editor=null;title.textContent=(mode==="edit"?"Editar":"Visualizar")+" página HTTP "+code; if(mode==="edit"){var form=document.createElement("form");form.method="post";form.action="' . esc_js(admin_url('admin-post.php')) . '";form.innerHTML="<input type=\"hidden\" name=\"action\" value=\"mrdef_block_pages_action\"><input type=\"hidden\" name=\"operation\" value=\"save\"><input type=\"hidden\" name=\"code\" value=\""+code+"\"><textarea name=\"content\" rows=\"16\" class=\"large-text code\" spellcheck=\"false\"></textarea><p class=\"description\">HTML até 128 KiB. PHP, scripts, formulários, campos e handlers inline são recusados.</p><iframe title=\"Prévia atualizada\" sandbox=\"\" style=\"width:100%;height:360px;background:#fff;border:1px solid #c3c4c7\"></iframe><p><button class=\"button button-primary\" type=\"submit\">Salvar página</button></p>";var nonce=document.createElement("input");nonce.type="hidden";nonce.name="_wpnonce";nonce.value="' . esc_js(wp_create_nonce('mrdef_block_pages')) . '";form.appendChild(nonce);editor=form.querySelector("textarea");editor.value=content;frame=form.querySelector("iframe");frame.srcdoc=content;body.appendChild(form);modal.querySelector(".mrdef-template-refresh").hidden=false;}else{frame=document.createElement("iframe");frame.title="Prévia da página HTTP "+code;frame.setAttribute("sandbox","");frame.style.cssText="display:block;width:100%;height:65vh;background:#fff;border:1px solid #c3c4c7";frame.setAttribute("data-template",content);frame.srcdoc=content;body.appendChild(frame);modal.querySelector(".mrdef-template-refresh").hidden=false;} modal.hidden=false;document.body.classList.add("mrdef-template-modal-open");}if(e.target.closest(".mrdef-template-close")){modal.hidden=true;document.body.classList.remove("mrdef-template-modal-open");}if(e.target.closest(".mrdef-template-refresh"))update();});var params=new URLSearchParams(window.location.search),code=params.get("preview")||params.get("edit"),mode=params.has("edit")?"edit":"preview";if(code){var target=document.querySelector(".mrdef-template-open[data-mode=\""+mode+"\"][data-code=\""+code+"\"]");if(target)target.click();}})();</script></div>';
}
