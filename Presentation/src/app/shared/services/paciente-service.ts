import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { PacienteCreateInput, PacienteModel, PacienteUpdateInput } from '../models/paciente-model';
import { environment } from '../../../environments/environment';

type ParametrosPaciente = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;
interface RespuestaPacientes {
    data: PacienteModel[];
    pagination: {
        offset: number;
        limit: number;
        total: number;
    };
}

@Injectable({ providedIn: 'root' })
export class PacienteService {
    private readonly parametros = signal<ParametrosPaciente | null>(null);
    private readonly pagina = signal({ offset: 0, limit: 5 });
    private readonly http = inject(HttpClient);

    readonly pacientes = httpResource<RespuestaPacientes>(() => {
        const parametros = this.parametros();
        const { offset, limit } = this.pagina();
        if (parametros === null) {
            return undefined;
        }

        return {
            url: `${_SERVIDOR}/pacientes/filter/${offset}/${limit}`,
            params: parametros,
        };
    });

    filtrar(parametros: ParametrosPaciente): void {
        this.pagina.update((p) => ({ ...p, offset: 0 }));
        this.parametros.set({ ...parametros });
    }

    paginar(offset: number, limit: number): void {
        this.pagina.set({ offset, limit });
    }

    guardar(datos: PacienteCreateInput | PacienteUpdateInput, id?: number) {
        if (id !== undefined) { // Modificando el paciente
            return this.http.put<any>(`${_SERVIDOR}/pacientes/${id}`, datos);
        } else { // Nuevo paciente
            return this.http.post<any>(`${_SERVIDOR}/pacientes`, datos);
        }
    }

    eliminar(id: number) {
        return this.http.delete<any>(`${_SERVIDOR}/pacientes/${id}`);
    }
}