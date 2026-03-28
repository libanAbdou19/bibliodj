<?php // admin/amendes.php
require_once '../config.php';
requireLogin('admin','superadmin');
$page='amendes';$isSA=isSuperAdmin();$idUniv=getUnivId();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Amendes — Admin Bibliothèque Nationale de Djibouti</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
  <header class="topbar">
    <div class="tb-left">
      <div class="tb-title">Gestion des amendes</div>
      <div class="tb-sub">Amendes de retard — Tarif <?= TARIF_JOUR ?> FDJ/jour</div>
    </div>
    <div class="tb-right">
      <button class="btn btn-outline btn-sm" onclick="exportCSV()">📥 CSV</button>
    </div>
  </header>
  <div class="content">
    <div class="kpi-row" style="margin-bottom:18px">
      <div class="kpi kpi-r"><div class="kpi-bg">💰</div><div class="kpi-ico">💰</div><div class="kpi-val" id="k-impayee">—</div><div class="kpi-lbl">Amendes impayées (FDJ)</div></div>
      <div class="kpi kpi-g"><div class="kpi-bg">✅</div><div class="kpi-ico">✅</div><div class="kpi-val" id="k-payee">—</div><div class="kpi-lbl">Amendes encaissées (FDJ)</div></div>
      <div class="kpi kpi-b"><div class="kpi-bg">📋</div><div class="kpi-ico">📋</div><div class="kpi-val" id="k-nb">—</div><div class="kpi-lbl">Nb. dossiers ouverts</div></div>
      <div class="kpi kpi-o"><div class="kpi-bg">📅</div><div class="kpi-ico">📅</div><div class="kpi-val" id="k-moy">—</div><div class="kpi-lbl">Retard moyen (jours)</div></div>
    </div>
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" id="q" placeholder="Membre, carte…" oninput="ft()"></div>
      <select class="fsel" id="fs" onchange="ft()">
        <option value="">Tous statuts</option>
        <option value="impayee">Impayées</option>
        <option value="en_attente_paiement">🕐 En attente paiement ligne</option>
        <option value="payee">Payées</option>
      </select>
    </div>
    <div class="card">
      <div class="tw">
        <table>
          <thead>
            <tr>
              <?= $isSA ? '<th>Univ.</th>' : '' ?>
              <th>#</th>
              <th>Membre</th>
              <th>Livre</th>
              <th>Jours retard</th>
              <th>Montant (FDJ)</th>
              <th>Date</th>
              <th>Statut</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="tbody">
            <tr>
              <td colspan="<?= $isSA ? 9 : 8 ?>" style="text-align:center;padding:32px;color:var(--muted)">⏳ Chargement des données...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<div id="toasts"></div>

<script>
(function() {
    console.log("Initialisation du script amendes...");
    const isSA = <?= $isSA ? 'true' : 'false' ?>;
    let all = [];

    function toast(m, t='ok') {
        const icons = {ok:'✅', err:'❌'};
        const el = document.createElement('div');
        el.className = `toast ${t}`;
        el.innerHTML = `<span>${icons[t] || ''}</span><span style="flex:1">${m}</span>`;
        const container = document.getElementById('toasts');
        if (container) {
            container.appendChild(el);
            setTimeout(() => el.remove(), 4500);
        }
    }

    async function load() {
        console.log("Démarrage du chargement des amendes...");
        const tbody = document.getElementById('tbody');
        try {
            const resp = await fetch('../api/amendes.php');
            console.log("Réponse API reçue:", resp.status);
            if (!resp.ok) throw new Error("Erreur serveur: " + resp.status);
            
            const result = await resp.json();
            console.log("JSON reçu:", result);
            
            all = result.data || [];
            
            const imp = all.filter(a => a.statut === 'impayee');
            const pay = all.filter(a => a.statut === 'payee');
            
            updateKpis(imp, pay);
            render(all);
            
        } catch (err) {
            console.error("Erreur lors du chargement:", err);
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="${isSA ? 9 : 8}" style="text-align:center;color:red;padding:20px;">Erreur de chargement: ${err.message}</td></tr>`;
            }
            toast("Impossible de charger les données", "err");
        }
    }

    function updateKpis(imp, pay) {
        setTxt('k-impayee', imp.reduce((s, a) => s + parseFloat(a.montant), 0).toLocaleString());
        setTxt('k-payee', pay.reduce((s, a) => s + parseFloat(a.montant), 0).toLocaleString());
        setTxt('k-nb', imp.length);
        const totJ = imp.reduce((s, a) => s + parseInt(a.jours_retard), 0);
        setTxt('k-moy', imp.length ? Math.round(totJ / imp.length) : 0);
    }

    function setTxt(id, val) {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    function render(rows) {
        const tb = document.getElementById('tbody');
        if (!tb) return;
        if (!rows.length) {
            tb.innerHTML = `<tr><td colspan="${isSA ? 9 : 8}"><div class="empty"><div class="empty-ico">💰</div><p>Aucune amende trouvée</p></div></td></tr>`;
            return;
        }
        
        tb.innerHTML = rows.map(a => {
            let actionCell;
            if (a.statut === 'impayee') {
                actionCell = `<button class="btn btn-green btn-xs" onclick="window.payerAmende(${a.id_amende},${a.montant})">💳 Encaisser</button>`;
            } else if (a.statut === 'en_attente_paiement') {
                actionCell = `
                    <div style="display:flex;gap:6px">
                        <button class="btn btn-green btn-xs" onclick="window.confirmerPaiement(${a.id_amende},${a.montant})">✅ Valider</button>
                        <button class="btn btn-outline btn-xs" onclick="window.annulerPaiement(${a.id_amende})">✖ Rejeter</button>
                    </div>`;
            } else {
                actionCell = `<span style="font-size:11px;color:var(--muted)">Payée le ${a.date_paiement||''}</span>`;
            }
            const statusBadge = {
                impayee: '<span class="badge b-red">Impayée</span>',
                en_attente_paiement: '<span class="badge b-blue">🕐 Paiement en ligne</span>',
                payee: '<span class="badge b-green">Payée</span>'
            }[a.statut] || `<span class="badge b-gray">${a.statut}</span>`;
            
            return `
            <tr>
                ${isSA ? `<td><span class='badge b-blue'>${a.univ_code}</span></td>` : ''}
                <td><code style="font-size:11px">#${a.id_amende}</code></td>
                <td>
                    <div style="display:flex;gap:8px;align-items:center">
                        <div class="av av-r av-sm">${(a.membre_nom || '?')[0]}</div>
                        <div>
                            <div style="font-weight:600;font-size:12.5px">${a.membre_nom}</div>
                            <div style="font-size:10.5px;color:var(--muted)">${a.numero_carte}</div>
                        </div>
                    </div>
                </td>
                <td style="font-size:12px;max-width:160px;overflow:hidden;text-overflow:ellipsis" title="${a.livre_titre}">${a.livre_titre}</td>
                <td class="tc"><strong>${a.jours_retard}</strong> j</td>
                <td><strong style="color:${a.statut === 'impayee' || a.statut === 'en_attente_paiement' ? 'var(--dj-red)' : 'var(--dj-green)'}">${parseFloat(a.montant).toLocaleString()} FDJ</strong></td>
                <td>${a.date_creation}</td>
                <td>${statusBadge}</td>
                <td>${actionCell}</td>
            </tr>`;
        }).join('');
    }

    window.ft = function() {
        const q = document.getElementById('q').value.toLowerCase();
        const s = document.getElementById('fs').value;
        render(all.filter(a => (
            (!q || `${a.membre_nom} ${a.numero_carte}`.toLowerCase().includes(q)) && 
            (!s || a.statut === s)
        )));
    };

    window.payerAmende = async function(id, montant) {
        if (!confirm(`Confirmer l'encaissement de ${parseFloat(montant).toLocaleString()} FDJ ?`)) return;
        await submitPut(id, montant, 'encaisser');
    };

    window.confirmerPaiement = async function(id, montant) {
        if (!confirm(`Valider ce paiement en ligne de ${parseFloat(montant).toLocaleString()} FDJ ?`)) return;
        await submitPut(id, montant, 'encaisser');
    };

    window.annulerPaiement = async function(id) {
        if (!confirm('Rejeter ce paiement en ligne et remettre l\'amende en impayée ?')) return;
        await submitPut(id, 0, 'annuler');
    };

    async function submitPut(id, montant, action) {
        try {
            const r = await fetch('../api/amendes.php', {method:'PUT', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id_amende:id, action})});
            const d = await r.json();
            toast(d.message, d.success ? 'ok' : 'err');
            if (d.success) load();
        } catch(e) {
            toast('Erreur de connexion', 'err');
        }
    }

    window.exportCSV = function() {
        if (!all.length) return;
        const h = ['ID', 'Membre', 'Carte', 'Livre', 'Jours', 'Montant FDJ', 'Date', 'Statut'];
        const rows = all.map(a => [a.id_amende, a.membre_nom, a.numero_carte, a.livre_titre, a.jours_retard, a.montant, a.date_creation, a.statut]);
        const csv = [h, ...rows].map(r => r.map(v => `"${v}"`).join(',')).join('\n');
        const el = document.createElement('a');
        el.href = 'data:text/csv;charset=utf-8,\uFEFF' + encodeURIComponent(csv);
        el.download = 'amendes_' + new Date().toISOString().slice(0, 10) + '.csv';
        el.click();
    };

    // Lancement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})();
</script>
</body>
</html>
