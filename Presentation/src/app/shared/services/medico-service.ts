import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { MedicoCreateInput, MedicoModel } from '../models/medico-model';
import { environment } from '../../../environments/environment';

type ParametrosMedico = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;
interface RespuestaMedicos {
  data: MedicoModel[];
  pagination: {
    offset: number;
    limit: number;
    total: number;
  };
}

interface RespuestaMedico {
  data: MedicoModel | null;
}

@Injectable({ providedIn: 'root' })
export class MedicoService {
  private readonly parametros = signal<ParametrosMedico | null>(null);
  private readonly medicoId = signal<number | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  readonly medicos = httpResource<RespuestaMedicos>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }

    return {
      url:  `${_SERVIDOR}/medicos/filter/${offset}/${limit}`,
      params: parametros,
    };
  });

  readonly medicoPorId = httpResource<RespuestaMedico>(() => {
    const id = this.medicoId();
    return id === null ? undefined : `${_SERVIDOR}/medicos/${id}`;
  });

  filtrar(parametros: ParametrosMedico): void {
    // un filtro nuevo vuelve a la primera página (se conserva el tamaño de página)
    this.pagina.update((p) => ({ ...p, offset: 0 }));
    // ...parametros usando el operador spread para crear un nuevo objeto y evitar mutaciones
    this.parametros.set({ ...parametros });
  }

  paginar(offset: number, limit: number): void {
    this.pagina.set({ offset, limit });
  }

  buscarPorId(id: number): void {
    this.medicoId.set(id);
  }

 guardar(datos: MedicoCreateInput, id?: number) {
    if (id !== undefined) { //Modificando el cliente
      return this.http.put<any>(`${_SERVIDOR}/medicos/${id}`, datos);
    } else { //Nuevo cliente
      return this.http.post<any>(`${_SERVIDOR}/medicos`, datos);
    }
  }
}
