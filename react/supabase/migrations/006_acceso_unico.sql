-- Un solo acceso: la cuenta que el dueño crea en Supabase → Authentication → Users.
-- Si la borra allí, puede crear otra y quedará como administrador.
create function private.tg_cuenta_unica() returns trigger language plpgsql security definer set search_path = '' as $$
begin
  perform pg_advisory_xact_lock(7240601);
  if exists (select 1 from public.usuarios where auth_id is not null) then raise exception 'El sistema ya tiene su única cuenta de acceso.'; end if;
  return new;
end $$;
-- Solo se vincula una cuenta creada o invitada desde el panel. Un registro público deja confirmation_sent_at y nunca obtiene acceso.
create function private.tg_vincular_admin() returns trigger language plpgsql security definer set search_path = '' as $$
begin
  if new.email is not null and new.email_confirmed_at is not null and (new.confirmation_sent_at is null or new.invited_at is not null) then
    perform pg_advisory_xact_lock(7240601);
    update public.usuarios set auth_id = new.id, email = new.email, estado = true where id = 1 and auth_id is null
      and not exists (select 1 from public.usuarios where auth_id is not null);
  end if;
  return null;
end $$;
revoke execute on function private.tg_cuenta_unica(), private.tg_vincular_admin() from public, anon, authenticated;
create trigger cuenta_unica before insert on auth.users for each row execute function private.tg_cuenta_unica();
create trigger vincular_admin after insert or update of email_confirmed_at on auth.users for each row execute function private.tg_vincular_admin();

create or replace function public.portada() returns jsonb language sql stable security definer set search_path = public, pg_temp as $$
  select jsonb_build_object('nombre', nombre_comercial, 'eslogan', eslogan, 'logo', logo, 'color', color_tema) from empresa where id = 1 $$;
