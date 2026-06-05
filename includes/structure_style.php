<?php

function he($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

function msg($msg, $err) {
    if ($msg) return '<div class="alert alert-success"><i class="ti ti-check"></i> ' . he($msg) . '</div>';
    if ($err) return '<div class="alert alert-danger"><i class="ti ti-alert-circle"></i> ' . he($err) . '</div>';
    return '';
}

function field($label, $type, $name, $placeholder='', $required=false) {
    $req = $required ? 'required' : '';
    return '<div class="field"><label>' . he($label) . '</label>'
        . '<input type="' . $type . '" name="' . $name . '" placeholder="' . he($placeholder) . '" ' . $req . '></div>';
}

function ensSelect($enseignants) {
    $html = '<option value="">— Aucun —</option>';
    foreach ($enseignants as $e) {
        $html .= '<option value="' . $e['id'] . '">' . he($e['prenom_fr'] . ' ' . $e['nom_fr']) . '</option>';
    }
    return $html;
}

function formBtns($formId) {
    return '<div style="display:flex;gap:10px;margin-top:14px">'
        . '<button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Enregistrer</button>'
        . '<button type="button" class="btn btn-outline" onclick="document.getElementById(\'' . $formId . '\').classList.remove(\'show\')"><i class="ti ti-x"></i> Annuler</button>'
        . '</div>';
}

function deleteForm($id, $confirm = 'Supprimer ?') {
    return '<form method="POST" style="display:inline" onsubmit="return confirm(\'' . he($confirm) . '\')">'
        . '<input type="hidden" name="action" value="supprimer">'
        . '<input type="hidden" name="id" value="' . (int)$id . '">'
        . '<button type="submit" class="btn btn-sm btn-danger"><i class="ti ti-trash"></i></button>'
        . '</form>';
}

function modalBtns() {
    return '<div style="display:flex;gap:10px;margin-top:16px">'
        . '<button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Enregistrer</button>'
        . '<button type="button" class="btn btn-outline" onclick="closeModal()"><i class="ti ti-x"></i> Annuler</button>'
        . '</div>';
}
?>
<style>
.page-header-band{background:#5b6fd6;margin:-24px -24px 20px;padding:20px 28px;display:flex;align-items:center;justify-content:space-between}
.page-header-band h1{font-size:18px;font-weight:700;color:#fff;display:flex;align-items:center;gap:10px;margin:0;flex:1}
.btn-primary{background:#5b6fd6;color:#fff;border:none;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:background .2s}
.btn-primary:hover{background:#4a5ec4}
.btn-outline{background:transparent;color:#5b6fd6;border:1.5px solid #5b6fd6;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:all .2s}
.btn-outline:hover{background:#eef0fb}
.btn-sm{padding:5px 12px;font-size:12px}
.btn-danger{background:#dc3545;color:#fff;border:none;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none}
.btn-danger:hover{background:#b02a37}
.count-line{font-size:13px;color:#94a3b8;margin-bottom:16px}
.form-add{background:#fff;border:1px solid #e8eaf0;border-radius:14px;padding:22px;margin-bottom:20px;display:none}
.form-add.show{display:block}
.form-title{font-size:14px;font-weight:700;color:#1a1f36;margin-bottom:16px;display:flex;align-items:center;gap:8px}
.grid-2{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}
.field{margin-bottom:12px}
.field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;display:block;margin-bottom:5px}
.field input,.field select,.field textarea{width:100%;border:1.5px solid #e8eaf0;border-radius:10px;padding:9px 12px;font-size:13.5px;outline:none;font-family:inherit;transition:border-color .2s;background:#fafbff}
.field input:focus,.field select:focus{border-color:#5b6fd6}
.item-card{background:#fff;border:1px solid #e8eaf0;border-radius:12px;margin-bottom:10px;overflow:hidden;transition:box-shadow .2s}
.item-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.08)}
.item-inner{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;gap:14px;flex-wrap:wrap}
.item-left{display:flex;align-items:center;gap:14px;flex:1;min-width:0}
.item-right{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.item-avatar{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;color:#fff;flex-shrink:0}
.item-avatar.info{background:linear-gradient(135deg,#3d52a0,#818cf8)}
.item-avatar.success{background:linear-gradient(135deg,#1d9e75,#34d399)}
.item-avatar.warning{background:linear-gradient(135deg,#ef9f27,#fbbf24)}
.item-avatar.danger{background:linear-gradient(135deg,#c62828,#f87171)}
.stat{text-align:center;min-width:60px}
.stat-num{font-size:1.2rem;font-weight:800;color:#1a1f36;margin:0}
.stat-label{font-size:11px;color:#94a3b8;font-weight:500}
.badge-info{background:#eef0fb;color:#3d52a0;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.text-muted{color:#94a3b8}
.empty-state{text-align:center;padding:48px;color:#94a3b8}
.empty-state i{font-size:40px;display:block;margin-bottom:12px;opacity:.35}
.empty-state p{font-size:14px}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:200;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal-box{background:#fff;border-radius:14px;width:500px;max-width:95vw;padding:28px;box-shadow:0 20px 60px rgba(0,0,0,.2)}
.modal-box h3{font-size:16px;font-weight:700;color:#1a1f36;margin-bottom:20px;display:flex;align-items:center;gap:8px}
.btn-edit{background:#eef0fb;color:#3d52a0;border:none;padding:7px 12px;border-radius:8px;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:4px;transition:background .15s}
.btn-edit:hover{background:#dde1f9}
</style>
