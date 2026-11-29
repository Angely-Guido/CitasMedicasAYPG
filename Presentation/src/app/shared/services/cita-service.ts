import { computed, inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { CitaInput, CitaModel, OpcionPersona } from '../models/cita-model';
import { Roles } from '../models/roles';
import { AuthService } from './auth.service';
import { environment } from '../../../environments/environment';

type ParametrosCita = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

interface RespuestaCitas {
    data: CitaModel[];
    pagination: {
        offset: number;
        limit: number;
        total: number;
    };
}

interface RespuestaLista {
    data: OpcionPersona[];
}

@Injectable({ providedIn: 'root' })
export class CitaService {
    private readonly http = inject(HttpClient);
    private readonly srvAuth = inject(AuthService);
    private readonly parametros = signal<ParametrosCita | null>(null);
    private readonly pagina = signal({ offset: 0, limit: 5 });

    readonly esAdmin = computed(() => this.srvAuth.userActualS().rol_id === Roles.Admin);

    readonly citas = httpResource<RespuestaCitas>(() => {
        const parametros = this.parametros();
        const rol = this.srvAuth.userActualS().rol_id;
        if (parametros === null || ![Roles.Admin, Roles.Medico, Roles.Paciente].includes(rol)) {
            return undefined;
        }
        const { offset, limit } = this.pagina();

        if (rol === Roles.Admin) {
            return {
                url: `${_SERVIDOR}/citas/filter/${offset}/${limit}`,
                params: parametros,
            };
        }
        return {
            url: `${_SERVIDOR}/citas/mis-citas`,
            params: { ...parametros, offset, limit },
        };
    });

    readonly medicos = httpResource<RespuestaLista>(() =>
        this.esAdmin() ? `${_SERVIDOR}/medicos` : undefined);
    readonly pacientes = httpResource<RespuestaLista>(() =>
        this.esAdmin() ? `${_SERVIDOR}/pacientes` : undefined);

    filtrar(parametros: ParametrosCita): void {
        this.pagina.update((p) => ({ ...p, offset: 0 }));
        this.parametros.set({ ...parametros });
    }

    paginar(offset: number, limit: number): void {
        this.pagina.set({ offset, limit });
    }

    recargar(): void {
        this.citas.reload();
    }

    detener(): void {
        this.parametros.set(null);
    }

    guardar(datos: CitaInput, id?: number) {
        if (id !== undefined) { // Modificando la cita
            return this.http.put<any>(`${_SERVIDOR}/citas/${id}`, datos);
        } else { // Nueva cita
            return this.http.post<any>(`${_SERVIDOR}/citas`, datos);
        }
    }

    cancelar(id: number) {
        return this.http.patch<any>(`${_SERVIDOR}/citas/cancel/${id}`, {});
    }

    marcarAtendida(id: number) {
        return this.http.patch<any>(`${_SERVIDOR}/citas/estado/${id}`, { estado: 'Completada' });
    }

    eliminar(id: number) {
        return this.http.delete<any>(`${_SERVIDOR}/citas/${id}`);
    }
}