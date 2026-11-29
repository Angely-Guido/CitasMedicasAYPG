import { Component, computed, inject, OnDestroy, OnInit, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { Observable } from 'rxjs';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatDialogModule, MatDialog } from '@angular/material/dialog';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatExpansionModule } from '@angular/material/expansion';
import { CitaService } from '../../shared/services/cita-service';
import { AuthService } from '../../shared/services/auth.service';
import { CitaInput, CitaModel, EstadoCita } from '../../shared/models/cita-model';
import { Roles } from '../../shared/models/roles';
import { FrmCita } from '../forms/frm-cita/frm-cita';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';

type FiltroCampo = 'estado' | 'medico_id' | 'paciente_id' | 'desde' | 'hasta';

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    MatPaginatorModule],
  selector: 'app-citas-component',
  styleUrl: './citas-component.css',
  templateUrl: './citas-component.html',
})
export class CitasComponent implements OnInit, OnDestroy {
  protected readonly srvCita = inject(CitaService);
  private readonly srvAuth = inject(AuthService);
  private readonly dialog = inject(MatDialog);

  readonly esAdmin = this.srvCita.esAdmin;
  readonly esMedico = computed(() => this.srvAuth.userActualS().rol_id === Roles.Medico);
  readonly esPaciente = computed(() => this.srvAuth.userActualS().rol_id === Roles.Paciente);

  readonly displayedColumns = computed(() => {
    if (this.esAdmin()) {
      return ['id', 'fecha_hora', 'paciente', 'medico', 'motivo', 'estado', 'botonera'];
    }
    if (this.esMedico()) {
      return ['fecha_hora', 'paciente', 'motivo', 'estado', 'botonera'];
    }
    return ['fecha_hora', 'medico', 'motivo', 'estado', 'botonera'];
  });

  readonly dataSource = computed(() => this.srvCita.citas.value()?.data ?? []);
  readonly totalCitas = computed(() => this.srvCita.citas.value()?.pagination?.total ?? 0);
  readonly medicos = computed(() => this.srvCita.medicos.value()?.data ?? []);
  readonly pacientes = computed(() => this.srvCita.pacientes.value()?.data ?? []);

  readonly errorListado = computed(() => {
    const error = this.srvCita.citas.error();
    return error ? this.mensajeError(error as HttpErrorResponse, 'No se pudieron cargar las citas') : null;
  });

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  panelFilterState = signal(false);

  readonly estados: { valor: EstadoCita; texto: string }[] = [
    { valor: 'Programada', texto: 'Programada' },
    { valor: 'Completada', texto: 'Atendido' },
    { valor: 'Cancelada', texto: 'Cancelada' },
  ];

  filtro = signal<Record<FiltroCampo, string>>({
    estado: '', medico_id: '', paciente_id: '', desde: '', hasta: ''
  });

  ngOnInit(): void {
    this.srvCita.paginar(0, this.pageSize());
    this.aplicarFiltro();
  }

  ngOnDestroy(): void {
    this.srvCita.detener();
  }

  setFiltro(campo: FiltroCampo, evento: Event) {
    const valor = (evento.target as HTMLInputElement | HTMLSelectElement).value;
    this.filtro.update((f) => ({ ...f, [campo]: valor }));
    this.aplicarFiltro();
  }
  private aplicarFiltro() {
    const parametros: Record<string, string> = {};
    for (const [campo, valor] of Object.entries(this.filtro())) {
      if (valor !== '') {
        parametros[campo] = valor;
      }
    }
    this.pageIndex.set(0);
    this.srvCita.filtrar(parametros);
  }
  onFilterClose() {
    this.filtro.set({ estado: '', medico_id: '', paciente_id: '', desde: '', hasta: '' });
    this.aplicarFiltro();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvCita.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }

  etiquetaEstado(estado: EstadoCita): string {
    return estado === 'Completada' ? 'Atendido' : estado;
  }
  claseEstado(estado: EstadoCita): string {
    const base = 'px-2 py-0.5 rounded-full text-xs font-semibold ';
    switch (estado) {
      case 'Programada': return base + 'bg-blue-100 text-blue-800';
      case 'Completada': return base + 'bg-green-100 text-green-800';
      default: return base + 'bg-red-100 text-red-800';
    }
  }
  // 2026-12-10 09:00:00 = 10/12/2026 09:00
  formatearFecha(fechaHora: string): string {
    return `${fechaHora.slice(8, 10)}/${fechaHora.slice(5, 7)}/${fechaHora.slice(0, 4)} ${fechaHora.slice(11, 16)}`;
  }
  // RN-05: una cita no se puede marcar como atendida antes de su fecha y hora
  esFutura(cita: CitaModel): boolean {
    return new Date(cita.fecha_hora.replace(' ', 'T')) > new Date();
  }

  private alertar(icono: string, mensaje: string, textoAceptar: string) {
    this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: { icono, texto: mensaje, textoAceptar }
    });
  }
  private mensajeError(error: HttpErrorResponse, porDefecto: string): string {
    const cuerpo = error.error;
    if (typeof cuerpo?.error === 'string') {
      return cuerpo.error;
    }
    if (cuerpo?.errors) {
      return Object.values<string>(cuerpo.errors).join(' ');
    }
    return porDefecto;
  }

  private ejecutar(peticion: Observable<unknown>, exito: string, falla: string) {
    peticion.subscribe({
      complete: () => {
        this.srvCita.recargar();
        this.alertar('check', exito, ' Aceptar ');
      },
      error: (error: HttpErrorResponse) => {
        this.alertar('error', this.mensajeError(error, falla), ' Aceptar ');
      },
    });
  }
  private confirmar(texto: string, textoAceptar: string, alAceptar: () => void) {
    const confirmacion = this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: 'warning',
        texto,
        textoAceptar,
        textoCancelar: ' Cancelar '
      }
    });
    confirmacion.afterClosed().subscribe((confirmado) => {
      if (confirmado === true) {
        alAceptar();
      }
    });
  }

  private mostrarDialogo(titulo: string, cita?: CitaModel) {
    const dialogRef = this.dialog.open<FrmCita, unknown, CitaInput | false | undefined>(FrmCita, {
      width: '50vw',
      maxWidth: '35rem',
      data: { title: titulo, data: cita },
      disableClose: true
    });
    dialogRef.afterClosed().subscribe((datosForm) => {
      if (datosForm === undefined || datosForm === false) {
        return;
      }
      this.ejecutar(
        this.srvCita.guardar(datosForm, cita?.id),
        cita === undefined ? 'Cita creada' : 'Cita actualizada',
        'No se pudo guardar la cita'
      );
    });
  }
  onCreate() {
    this.mostrarDialogo('Nueva Cita');
  }
  onEdit(cita: CitaModel) {
    this.mostrarDialogo('Editar Cita', cita);
  }
  onCancel(cita: CitaModel) {
    this.confirmar(
      `¿Desea cancelar la cita del ${this.formatearFecha(cita.fecha_hora)}?`,
      ' Cancelar cita ',
      () => this.ejecutar(this.srvCita.cancelar(cita.id), 'Cita cancelada', 'No se pudo cancelar la cita')
    );
  }
  onAtender(cita: CitaModel) {
    this.confirmar(
      `¿Marcar como atendida la cita del ${this.formatearFecha(cita.fecha_hora)}?`,
      ' Marcar atendida ',
      () => this.ejecutar(this.srvCita.marcarAtendida(cita.id), 'Cita marcada como atendida', 'No se pudo cambiar el estado de la cita')
    );
  }
  onDelete(cita: CitaModel) {
    this.confirmar(
      `¿Desea eliminar la cita del ${this.formatearFecha(cita.fecha_hora)}?`,
      ' Eliminar ',
      () => this.ejecutar(this.srvCita.eliminar(cita.id), 'Cita eliminada', 'No se pudo eliminar la cita')
    );
  }
}