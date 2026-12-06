<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('CREATE OR REPLACE FUNCTION public.update_inventory_sales_updated_at() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
  NEW."updated_at" = CURRENT_TIMESTAMP;
  RETURN NEW;
END;
$$;');
        DB::unprepared('CREATE OR REPLACE FUNCTION public.update_updated_at_column() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;');
        DB::unprepared('CREATE TRIGGER inventory_sales_updated_at BEFORE UPDATE ON public.inventory_sales FOR EACH ROW EXECUTE FUNCTION public.update_inventory_sales_updated_at();');
        DB::unprepared('CREATE TRIGGER update_payroll_suppliers_updated_at BEFORE UPDATE ON public.payroll_suppliers FOR EACH ROW EXECUTE FUNCTION public.update_updated_at_column();');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS inventory_sales_updated_at ON public.inventory_sales');
        DB::unprepared('DROP TRIGGER IF EXISTS update_payroll_suppliers_updated_at ON public.payroll_suppliers');
        DB::unprepared('DROP FUNCTION IF EXISTS public.update_inventory_sales_updated_at()');
        DB::unprepared('DROP FUNCTION IF EXISTS public.update_updated_at_column()');
    }
};
