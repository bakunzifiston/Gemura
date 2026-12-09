# Legacy walk-in sales and the "needs review" count

**Rule (config/legacy_walk_in.php).** A sale is shown as **Legacy** and left out of the attention count only when ALL hold: one party is a placeholder account named "System" with **no members**; the other party is an account **listed as verified** (today only GAHENGERI); the sale was **imported from the old system** (has a legacy id); and it is **accepted**. Duplicates, payments on cancelled sales and an impossible date win over Legacy. Any other "System" record (for example the 6 sales to KOPERATIVE KOZAMGI) keeps the flag *Placeholder account* and counts as needing attention until someone verifies it and adds the account to the config.

**Counts (GAHENGERI, verified on the data).**
| Page | Before (flagged) | After: needs attention | Legacy |
|---|---:|---:|---:|
| Milk sales (sold) | 122 | **7** | 115 |
| Milk collection (bought) | 636 | **38** | 598 |
The 45 that remain: 35 probable duplicates, 1 possible duplicate, 5 paid but cancelled/rejected, 4 without a supplier relationship. Whole database: 713 legacy records (all GAHENGERI), 462 needing attention (the other accounts), 6 unverified placeholder records still flagged.

**Behaviour.** The badge counts exactly what `?review=1` lists, per page (a collection centre's Milk sales and Milk collection are separate pages; other accounts count per tab). `?review=legacy` lists the legacy records. Nothing is stored or changed on any sale; to undo, remove the account from the config.
