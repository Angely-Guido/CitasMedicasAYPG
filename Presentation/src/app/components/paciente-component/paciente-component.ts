import { Component, computed, effect, inject, OnInit, signal, untracked } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { MatTableModule } from '@angular/material/table';
import { MatDialogModule, MatDialog } from '@angular/material/dialog';
import { MatInputModule } from '@angular/material/input';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatExpansionModule } from '@angular/material/expansion';
import { form, FormField } from '@angular/forms/signals';
import { PacienteService } from '../../shared/services/paciente-service';
import { PacienteCreateInput, PacienteModel, PacienteUpdateInput } from '../../shared/models/paciente-model';
import { FrmPaciente } from '../forms/frm-paciente/frm-paciente';
import { FrmResetPassword } from '../forms/frm-reset-password/frm-reset-password';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';

type FilterForm = {
  nombre: string;
  cedula: string;
};

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-paciente-component',
  styleUrl: './paciente-component.css',
  templateUrl: './paciente-component.html',
})
export class PacienteComponent implements OnInit {
  filtro: { nombre: string; cedula: string } = { nombre: '', cedula: '' };
  displayedColumns: string[] = [
    'id',
    'cedula',
    'nombre_completo',
    'fecha_nacimiento',
    'telefono',
    'botonera'
  ];
  dataSource = signal<PacienteModel[]>([]);
  srvPaciente = inject(PacienteService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);

  // Paginación
  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalPacientes = computed(() => this.srvPaciente.pacientes.value()?.pagination?.total ?? 0);

  objFilter = signal<FilterForm>({
    nombre: '',
    cedula: ''
  });

  frmFilter = form(this.objFilter, (s) => {
    s.nombre;
    s.cedula;
  });

  constructor() {
    effect(() => {
      const respuesta = this.srvPaciente.pacientes.value();
      if (respuesta !== undefined) {
        this.dataSource.set(respuesta.data);
      }
    });
    effect(() => {
      const { nombre, cedula } = this.objFilter();
      this.filtro = { nombre, cedula };
      untracked(() => this.filtrarPacientes());
    });
  }

  private resetearFiltro() {
    this.objFilter.set({ nombre: '', cedula: '' });
  }

  private filtrarPacientes() {
    this.pageIndex.set(0);
    this.srvPaciente.filtrar(this.filtro);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvPaciente.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
  }
  private alertar(icono: string, mensaje: string, textoAceptar: string) {
    this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: icono,
        texto: mensaje,
        textoAceptar: textoAceptar
      }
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

  public mostrarDialogo(titulo: string, datos?: PacienteModel, info?: boolean) {
    const dialogRef = this.dialog.open<FrmPaciente, unknown, PacienteCreateInput | PacienteUpdateInput | false | undefined>(FrmPaciente, {
      width: '50vw',
      maxWidth: '35rem',
      data: {
        title: titulo,
        data: datos,
        info: info
      },
      disableClose: true
    });
    dialogRef.afterClosed().subscribe((datosForm) => {
      if (datosForm === undefined || datosForm === false) {
        return;
      }

      this.srvPaciente.guardar(datosForm, datos?.id).subscribe({
        complete: () => {
          this.resetearFiltro();
          this.alertar('check', datos === undefined ? 'Datos creados' : 'Datos actualizados', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo guardar el paciente'), ' Aceptar ');
        },
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Paciente');
  }
  onEdit(paciente: PacienteModel) {
    this.mostrarDialogo('Editar Paciente', paciente);
  }
  onInfo(paciente: PacienteModel) {
    this.mostrarDialogo('Detalle del Paciente', paciente, true);
  }
  onDelete(paciente: PacienteModel) {
    const confirmacion = this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: 'warning',
        texto: `¿Desea eliminar al paciente ${paciente.nombre_completo}?`,
        textoAceptar: ' Eliminar ',
        textoCancelar: ' Cancelar '
      }
    });
    confirmacion.afterClosed().subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvPaciente.eliminar(paciente.id!).subscribe({
        complete: () => {
          this.resetearFiltro();
          this.alertar('check', 'Paciente eliminado', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo eliminar el paciente'), ' Aceptar ');
        },
      });
    });
  }
  onResetPassw(paciente: PacienteModel) {
    this.dialog.open(FrmResetPassword, {
      width: '50vw',
      maxWidth: '30rem',
      data: { usuarioId: paciente.usuario_id, nombre: paciente.nombre_completo },
      disableClose: true
    });
  }
  onFilterClose() {
    this.resetearFiltro();
    this.panelFilterState.set(false);
  }
  toggleFilterPanel(): void {
    this.panelFilterState.update((isOpen) => !isOpen);
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}