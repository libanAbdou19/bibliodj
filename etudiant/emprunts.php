<?php // etudiant/emprunts.php
require_once '../config.php';
requireLogin('etudiant','enseignant');
updateRetards(getUnivId());
$page='emprunts'; $idM=getMembreId();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mes emprunts — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<?php include '../includes/sidebar_etudiant.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <div class="tb-title">Mes emprunts</div>
      <div class="tb-sub">Historique et gestion de vos emprunts</div>
    </div>
  </header>
  <div class="content">
    <!-- Alerte statut -->
    <div id="status-bar"></div>

    <div class="toolbar">
      <select class="fsel" id="fs" onchange="ft()">
        <option value="">Tous</option>
        <option value="actif">En cours (Actif/Retard)</option>
        <option value="rendu">Historique (Rendus)</option>
      </select>
    </div>
    <div class="card"><div class="tw"><table>
      <thead><tr>
        <th>#</th>
        <th>Livre</th>
        <th>Date emprunt</th>
        <th>Date limite</th>
        <th>Retour réel</th>
        <th>Retard</th>
        <th>Statut</th>
        <th>Action</th>
      </tr></thead>
      <tbody id="tbody">
        <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement...</td></tr>
      </tbody>
    </table></div></div>

    <div class="alert a-info" style="margin-top:16px">
      ℹ️ Vous pouvez initier le retour d'un livre ici. Le retour reste soumis à validation par la bibliothèque.
      Votre carte : <strong><?= h($_SESSION['numero_carte'] ?? '') ?></strong>
    </div>
  </div>
</div>
<div id="toasts"></div>

<script>
(function() {
    const idM = <?= (int)$idM ?>;
    const TARIF = <?= TARIF_JOUR ?>;
    let all = [];

    function toast(m, t='ok') {
        const icons = {ok:'✅', err:'❌', warn:'⚠️'};
        const el = document.createElement('div');
        el.className = `toast ${t}`;
        el.innerHTML = `<span>${icons[t]||''}</span><span style="flex:1">${m}</span>`;
        const c = document.getElementById('toasts');
        if(c){ c.appendChild(el); setTimeout(() => el.remove(), 5000); }
    }

    const cls = {actif:'b-green', retard:'b-red', rendu:'b-gray', en_attente:'b-blue'};
    const labels = {actif:'En cours ✅', retard:'En retard ⚠️', rendu:'Rendu ✓', en_attente:'En attente 🕐'};

    async function load() {
        try {
            const r = await fetch(`../api/emprunts.php?id_membre=${idM}`);
            const d = await r.json();
            all = d.data || [];
            updateStatusBar();
            render(all);
        } catch(e) {
            document.getElementById('tbody').innerHTML = `<tr><td colspan="8" style="text-align:center;color:red;padding:20px;">Erreur de chargement</td></tr>`;
        }
    }

    function updateStatusBar() {
        const bar = document.getElementById('status-bar');
        const actifs = all.filter(e => e.statut === 'actif' || e.statut === 'retard' || e.statut === 'en_attente');
        if (actifs.length > 0) {
            const retard = all.filter(e => e.statut === 'retard');
            const msg = retard.length > 0
                ? `⚠️ Vous avez un livre en retard depuis <strong>${retard[0].jours_retard} jour(s)</strong>. Retournez-le pour éviter des amendes supplémentaires.`
                : `📖 Vous avez un emprunt en cours. Retournez votre livre avant d'en emprunter un nouveau.`;
            bar.innerHTML = `<div class="alert ${retard.length > 0 ? 'a-warn' : 'a-info'}" style="margin-bottom:16px">${msg}</div>`;
        } else {
            bar.innerHTML = '';
        }
    }

    function render(rows) {
        const tb = document.getElementById('tbody');
        if (!rows.length) {
            tb.innerHTML = '<tr><td colspan="8"><div class="empty"><div class="empty-ico">📖</div><p>Aucun emprunt. Visitez le catalogue pour faire une demande !</p></div></td></tr>';
            return;
        }
        tb.innerHTML = rows.map(e => {
            const j = Math.max(0, parseInt(e.jours_retard || 0));
            const canReturn = (e.statut === 'actif' || e.statut === 'retard');
            const btnRetour = canReturn
                ? `<button class="btn btn-outline btn-xs" onclick="retourner(${e.id_emprunt}, '${e.livre_titre.replace(/'/g,"\\'")}')">↩ Retourner</button>`
                : '<span style="font-size:11px;color:var(--muted)">—</span>';
            return `<tr>
                <td><code style="font-size:11px;color:var(--muted)">#${e.id_emprunt}</code></td>
                <td>
                    <div style="font-weight:600;font-size:13px">${e.livre_titre}</div>
                    <div style="font-size:11px;color:var(--muted)">${e.isbn}</div>
                </td>
                <td>${e.date_emprunt}</td>
                <td style="color:${j>0?'var(--dj-red)':'inherit'}">${e.date_retour_prevue}</td>
                <td>${e.date_retour_reelle || '<span style="color:var(--muted)">—</span>'}</td>
                <td>${j > 0
                    ? `<span class="badge b-red">+${j} j (${j*TARIF} FDJ)</span>`
                    : '<span class="badge b-green">À jour</span>'
                }</td>
                <td><span class="badge ${cls[e.statut]||'b-gray'}">${labels[e.statut]||e.statut}</span></td>
                <td>${btnRetour}</td>
            </tr>`;
        }).join('');
    }

    window.retourner = async function(id, titre) {
        if (!confirm(`Confirmer le retour du livre :\n"${titre}" ?\n\nLe retour sera enregistré aujourd'hui.`)) return;
        try {
            const r = await fetch('../api/emprunts.php', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id_emprunt: id, action: 'retour'})
            });
            const d = await r.json();
            if (d.success) {
                toast(d.message || 'Retour enregistré avec succès !', 'ok');
                load();
            } else {
                toast(d.message || 'Erreur lors du retour', 'err');
            }
        } catch(e) {
            toast('Erreur de connexion', 'err');
        }
    };

    window.ft = function() {
        const s = document.getElementById('fs').value;
        render(s ? all.filter(e => e.statut === s) : all);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})();
</script>
</body>
</html>
