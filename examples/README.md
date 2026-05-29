# Examples

## `demo.php` — spustiteľné demo

Value objekty fungujú aj mimo Laravelu, takže demo spustíš priamo:

```bash
composer install
php examples/demo.php
```

Ukazuje validáciu IČO / rodného čísla / IBAN / IČ DPH, generovanie IBAN
z tuzemského účtu a extrakciu dátumu narodenia a pohlavia z rodného čísla.

## `LaravelUsage.php` — integrácia v Laravel appke

Ilustračné (nespúšťa sa) snippety pre reálne použitie:

- **FormRequest** s `ValidIco` / `ValidDic` / `ValidIban`
- **Eloquent model** s castmi `AsIco` / `AsIban`
- **Controller** s `Czsk::company()` na predvyplnenie firemných údajov z ARES/RPO

> Company lookup vyžaduje bežiacu Laravel aplikáciu (kvôli HTTP klientovi
> a cache). Vo `demo.php` preto nie je.
