# Parameters {#top}

The values a program repeats in its printouts, forms and pages: names, addresses, pictures and print models. Every plugin opens this page from its own menu and shows its parameters there.

## The fields {#campi}

The parameters are gathered in titled boxes, as the plugin grouped them.

Under each field is the name of the parameter, the one the print models use (for instance `${param:evento}`). Depending on the type you write a text, an address or a number, tick a box or choose from a list: the pictures already uploaded, or the print models that suit. *— none —* leaves the parameter empty; an entry followed by *(not found)* is a value whose file is gone.

A field shown as plain text can be read but not changed.

## Saving {#salva}

**Save** sends only the fields you changed, and **Changes saved.** appears. A refused value stays in its field with the reason below, for instance an address that does not begin with `http://` or `https://`: the others are saved all the same. There is no undo: to go back, type the previous value and save.

## Other parameters {#altri}

At the bottom, under **Other parameters**, administrators also see the ones no plugin declares: for instance those left by the text files of an earlier version.

## If something goes wrong {#problemi}

- if the list does not load, a red message says why (session expired or not allowed, server error) and **Retry** tries again;
- *There are no parameters to show*: the plugin declares none, or your user may see none.
