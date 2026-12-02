# Changelog

## 0.2.0

- **Registro modifiche**: nuova scheda nel pannello, su ogni sito (padre e sottositi). Segna da sola ogni cambio ai campi delle schede del CPT (prezzi, venduta, descrizione, misure, trasporto, galleria, immagine in evidenza), al titolo e allo stato: data, utente, scheda, campo, prima → dopo. Ricerca per cucina, utente o valore, 50 righe per pagina, si tengono le ultime 5000 modifiche.
- Ogni sito ha la sua tabella (`{prefisso}lu3g_sm_registro`), creata da sola alla prima visita, anche sui sottositi di un multisite attivato in rete. Si cancella alla disinstallazione.
- Pannello: schede e testate delle card vanno a capo sugli schermi stretti.

## 0.1.0

Prima versione: solo lettura, non modifica nessun contenuto.

- Pannello sotto il menu LU3G, con modalità **Padre** (sito singolo) e **Ricevente** (multisite, da attivare in rete). La modalità si sceglie da sola e si può cambiare nella Guida.
- **Collegamenti**: reti riceventi con super amministratore e password applicazione, bottone "Prova collegamento" che legge lo stato della rete e l'elenco dei sottositi.
- **Negozi**: tabella termine → sottosito con proposta automatica per nome (solo se chiaramente la migliore), da confermare e salvare; "Prova tutti" controlla che ogni sottosito risponda e abbia il CPT.
- Ricevente: endpoint `lu3g-sm/v1/stato` e `lu3g-sm/v1/sottositi`, protetti da password applicazione.
