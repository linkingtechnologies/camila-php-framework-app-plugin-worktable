# Parametri {#top}

I valori che un programma ripete nelle stampe, nei moduli e nelle pagine: nomi, indirizzi, immagini e modelli di stampa. Ogni plugin apre questa pagina dal proprio menu e ci mostra i suoi parametri.

## I campi {#campi}

I parametri sono raccolti in riquadri con un titolo, come li ha raggruppati il plugin.

Sotto ogni campo c'è il nome del parametro, quello con cui lo richiamano i modelli di stampa (per esempio `${param:evento}`). A seconda del tipo si scrive un testo, un indirizzo o un numero, si spunta una casella o si sceglie da un elenco: le immagini già caricate, oppure i modelli di stampa adatti. *— nessuno —* lascia il parametro vuoto; una voce seguita da *(non trovato)* è un valore il cui file non c'è più.

Un campo mostrato come semplice testo si può leggere ma non modificare.

## Salvare {#salva}

**Salva** invia solo i campi che hai cambiato, e compare **Modifiche salvate.** Un valore rifiutato resta nel campo con il motivo sotto, per esempio un indirizzo che non inizia con `http://` o `https://`: gli altri vengono salvati lo stesso. Non c'è un annulla: per tornare indietro scrivi il valore di prima e salva.

## Altri parametri {#altri}

In fondo, sotto **Altri parametri**, gli amministratori vedono anche quelli che nessun plugin dichiara: per esempio quelli rimasti dai file di testo di una versione precedente.

## Se qualcosa non va {#problemi}

- se l'elenco non si carica, un messaggio rosso dice perché (sessione scaduta o permessi insufficienti, errore del server) e **Riprova** ci riprova;
- *Non ci sono parametri da mostrare*: il plugin non ne dichiara, o nessuno è visibile al tuo utente.
