<?php // etudiant/amendes.php
require_once '../config.php';
requireLogin('etudiant','enseignant');
$page='amendes'; $idM = getMembreId();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mes amendes — Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<?php include '../includes/sidebar_etudiant.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <div class="tb-title">Mes amendes</div>
      <div class="tb-sub">Amendes de retard et paiements en ligne</div>
    </div>
  </header>
  <div class="content">
    <div id="banner"></div>
    <div class="card"><div class="tw"><table>
      <thead>
        <tr>
          <th>Livre</th>
          <th>Jours de retard</th>
          <th>Montant</th>
          <th>Date amende</th>
          <th>Statut</th>
          <th>Payé le</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody id="tbody">
        <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">⏳ Chargement...</td></tr>
      </tbody>
    </table></div></div>

    <div class="alert a-info" style="margin-top:16px">
      💡 Vous pouvez demander un paiement en ligne. La bibliothèque validera votre paiement.
      Tarif : <strong><?= TARIF_JOUR ?> FDJ/jour</strong> de retard.
    </div>
  </div>
</div>
<div id="toasts"></div>

<!-- Confirmation modal -->
<div class="backdrop" id="m-pay">
  <div class="modal" style="max-width:440px">
    <div class="mhead" style="margin-bottom:20px;padding-bottom:12px">
      <div class="mtitle" style="font-size:20px">💳 Paiement en ligne</div>
      <span class="mclose" onclick="closeModal()">×</span>
    </div>
    <p id="modal-text" style="color:var(--ink2);font-size:14px;line-height:1.6;margin-bottom:20px"></p>
    <div class="mfoot" style="margin-top:20px;padding-top:16px">
      <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
      <button class="btn btn-green" id="modal-confirm-btn">Confirmer le paiement</button>
    </div>
  </div>
</div>

<script>
(function() {
    const idM = <?= (int)$idM ?>;
    const TARIF = <?= TARIF_JOUR ?>;
    let all = [];
    let pendingPayId = null;

    function toast(m, t='ok') {
        const icons = {ok:'✅', err:'❌', warn:'⚠️'};
        const el = document.createElement('div');
        el.className = `toast ${t}`;
        el.innerHTML = `<span>${icons[t]||''}</span><span style="flex:1">${m}</span>`;
        const c = document.getElementById('toasts');
        if (c) { c.appendChild(el); setTimeout(() => el.remove(), 5000); }
    }

    async function load() {
        try {
            const r = await fetch(`../api/amendes.php?id_membre=${idM}`);
            const d = await r.json();
            all = d.data || [];
            updateBanner();
            render(all);
        } catch(e) {
            document.getElementById('tbody').innerHTML = `<tr><td colspan="7" style="text-align:center;color:red;padding:20px;">Erreur de chargement</td></tr>`;
        }
    }

    function updateBanner() {
        const banner = document.getElementById('banner');
        const total = all.filter(a => a.statut === 'impayee' || a.statut === 'en_attente_paiement')
                         .reduce((s, a) => s + parseFloat(a.montant), 0);
        const impayees = all.filter(a => a.statut === 'impayee');
        const enAttente = all.filter(a => a.statut === 'en_attente_paiement');

        if (total > 0) {
            let msg = `⚠️ Vous avez <strong>${total.toLocaleString()} FDJ</strong> d'amendes. Vos emprunts sont <strong>bloqués</strong> jusqu'au paiement.`;
            if (enAttente.length > 0) {
                msg += ` <span style="color:var(--dj-green)">✅ ${enAttente.length} paiement(s) en attente de validation.</span>`;
            }
            banner.innerHTML = `<div class="alert a-danger" style="margin-bottom:16px">${msg}</div>`;
        } else {
            banner.innerHTML = '';
        }
    }

    const statusLabels = {
        impayee: { badge: 'b-red', label: 'Impayée' },
        en_attente_paiement: { badge: 'b-blue', label: '🕐 En attente de validation' },
        payee: { badge: 'b-green', label: 'Payée ✓' }
    };

    function render(rows) {
        const tb = document.getElementById('tbody');
        if (!rows.length) {
            tb.innerHTML = '<tr><td colspan="7"><div class="empty"><div class="empty-ico">✅</div><p>Aucune amende. Continuez à rendre vos livres à temps !</p></div></td></tr>';
            return;
        }
        tb.innerHTML = rows.map(a => {
            const st = statusLabels[a.statut] || { badge: 'b-gray', label: a.statut };
            let action = '<span style="font-size:11px;color:var(--muted)">—</span>';
            if (a.statut === 'impayee') {
                action = `<button class="btn btn-outline btn-xs" onclick="demanderPaiement(${a.id_amende}, '${a.livre_titre.replace(/'/g,"\\'")}', ${a.montant})">💳 Payer en ligne</button>`;
            } else if (a.statut === 'en_attente_paiement') {
                action = `<span style="font-size:11px;color:var(--dj-green)">⏳ En attente de validation</span>`;
            }
            return `<tr>
                <td><strong>${a.livre_titre}</strong></td>
                <td class="tc"><strong>${a.jours_retard}</strong> jours</td>
                <td><strong style="color:${a.statut==='payee'?'var(--dj-green)':'var(--dj-red)'}">${parseFloat(a.montant).toLocaleString()} FDJ</strong></td>
                <td>${a.date_creation}</td>
                <td><span class="badge ${st.badge}">${st.label}</span></td>
                <td>${a.date_paiement || '<span style="color:var(--muted)">—</span>'}</td>
                <td>${action}</td>
            </tr>`;
        }).join('');
    }

    window.demanderPaiement = function(id, titre, montant) {
        pendingPayId = id;
        document.getElementById('modal-text').innerHTML =
            `Demande de paiement en ligne pour l'amende du livre<br><strong>"${titre}"</strong><br><br>Montant : <strong style="color:var(--dj-red)">${parseFloat(montant).toLocaleString()} FDJ</strong><br><br>La bibliothèque recevra une notification et confirmera votre paiement.`;
        document.getElementById('m-pay').classList.add('open');
    };

    window.closeModal = function() {
        pendingPayId = null;
        document.getElementById('m-pay').classList.remove('open');
    };

    document.getElementById('modal-confirm-btn').addEventListener('click', async function() {
        if (!pendingPayId) return;
        this.textContent = 'Envoi...';
        this.disabled = true;
        try {
            const r = await fetch('../api/amendes.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id_amende: pendingPayId})
            });
            const d = await r.json();
            closeModal();
            toast(d.message, d.success ? 'ok' : 'err');
            if (d.success) load();
        } catch(e) {
            toast('Erreur de connexion', 'err');
        } finally {
            this.textContent = 'Confirmer le paiement';
            this.disabled = false;
        }
    });

    // Close modal on backdrop click
    document.getElementById('m-pay').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})();
</script>
</body>
</html>
