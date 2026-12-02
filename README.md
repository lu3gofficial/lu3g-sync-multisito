# LU3G Sync Multisito

Plugin WordPress di LU3G Agenzia Web. Tiene allineati i contenuti di un **CPT** tra un **sito padre** e i **sottositi di uno o più multisite**: il sottosito di destinazione si sceglie da un termine della scheda (per esempio il negozio).

Nato per i siti Pianeta Casa: l'outlet (sito singolo, CPT `pronta-consegna` con tassonomia `negozio`) è il padre, i multisite Cucine Lube e Creo Kitchens (un sottosito per negozio) ricevono.

## Come funziona

1. **Padre** (sito singolo): si modificano le schede. Il plugin legge il termine e manda la scheda al sottosito collegato.
2. **Ricevente** (multisite): il plugin si attiva **in rete**, e ogni sottosito riceve senza altre impostazioni.
3. Il collegamento usa le **password applicazione** di WordPress di un super amministratore della rete. Le password restano solo nelle opzioni del sito padre, mai nel repository.
4. Il plugin **non crea, rinomina o elimina mai** termini o sottositi: un termine senza sottosito resta solo sul padre.

## Stato

| Versione | Cosa fa |
|---|---|
| 0.1.0 | Pannello, collegamenti, tabella negozio → sottosito, prove di collegamento. Solo lettura. |
| 0.2.0 | Registro modifiche su ogni sito (chi, quando, campo, prima → dopo). |
| 0.3.0 | Invio di una scheda (campi JetEngine e foto) al sottosito. |
| 0.4.0 | Abbinamento iniziale delle schede già presenti, con anteprima. |
| 1.0.0 | Sincronizzazione completa: salvataggio, vendita, cambio negozio, cestino. |

## Impostazioni

- Menu **LU3G → Sync Multisito** (o voce propria se LU3G Hub non c'è).
- Filtri: `lu3g_sm_campi_registro` (campi seguiti dal registro), `lu3g_sm_cpt_ricevente` (CPT accettato dal ricevente), `lu3g_sm_parole_ignorate` (parole ignorate nel confronto dei nomi).

## Prove

```bash
php tests/proponi.test.php
```
