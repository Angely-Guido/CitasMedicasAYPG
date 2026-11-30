import { Component, computed, effect, inject, OnInit, signal } from '@angular/core';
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
import { AdministradorService } from '../../shared/services/administrador-service';
import { AuthService } from '../../shared/services/auth.service';
import { AdministradorCreateInput, AdministradorModel } from '../../shared/models/administrador-model';
import { FrmAdministrador } from '../forms/frm-administrador/frm-administrador';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';
import { FrmResetPassword } from '../forms/frm-reset-password/frm-reset-password';

type FilterForm = {
  nombre: string;
};

@Component({
  imports: [MatCardModule, MatButtonModule, MatIconModule, MatTableModule,
    MatDialogModule, MatExpansionModule, MatFormFieldModule, MatInputModule,
    FormField, MatPaginatorModule],
  selector: 'app-admin-component',
  styleUrl: './admin-component.css',
  templateUrl: './admin-component.html',
})
export class AdminComponent implements OnInit {
  filtro: { nombre: string } = { nombre: '' };
  displayedColumns: string[] = [
    'id',
    'nombre_completo',
    'username',
    'botonera'
  ];
  dataSource = signal<AdministradorModel[]>([]);
  srvAdministrador = inject(AdministradorService);
  private readonly srvAuth = inject(AuthService);
  dialog = inject(MatDialog);
  panelFilterState = signal(false);

  readonly opcionesPagina = [5, 10, 20];
  pageIndex = signal(0);
  pageSize = signal(5);
  totalAdministradores = computed(() => this.srvAdministrador.administradores.value()?.pagination?.total ?? 0);

  objFilter = signal<FilterForm>({
    nombre: ''
  });

  frmFilter = form(this.objFilter, (s) => {
    s.nombre;
  });

  constructor() {
    effect(() => {
      const respuesta = this.srvAdministrador.administradores.value();
      if (respuesta !== undefined) {
        this.dataSource.set(respuesta.data);
      }
    });
  }

  private resetearFiltro() {
    this.filtro = { nombre: '' };
    this.filtrarAdministradores();
  }
  private filtrarAdministradores() {
    this.pageIndex.set(0);
    this.srvAdministrador.filtrar(this.filtro);
  }
  onPage(evento: PageEvent) {
    this.pageIndex.set(evento.pageIndex);
    this.pageSize.set(evento.pageSize);
    this.srvAdministrador.paginar(evento.pageIndex * evento.pageSize, evento.pageSize);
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

  public mostrarDialogo(titulo: string, datos?: AdministradorModel) {
    const dialogRef = this.dialog.open<FrmAdministrador, unknown, AdministradorCreateInput | false | undefined>(FrmAdministrador, {
      width: '50vw',
      maxWidth: '35rem',
      data: {
        title: titulo,
        data: datos
      },
      disableClose: true
    });
    dialogRef.afterClosed().subscribe((datosForm) => {
      if (datosForm === undefined || datosForm === false) {
        return;
      }

      this.srvAdministrador.guardar(datosForm, datos?.id).subscribe({
        complete: () => {
          this.resetearFiltro();
          this.alertar('check', datos === undefined ? 'Datos creados' : 'Datos actualizados', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo guardar el administrativo'), ' Aceptar ');
        },
      });
    });
  }

  onCreate() {
    this.mostrarDialogo('Nuevo Administrativo');
  }
  onEdit(admin: AdministradorModel) {
    this.mostrarDialogo('Editar Administrativo', admin);
  }
  onDelete(admin: AdministradorModel) {
    const confirmacion = this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: 'warning',
        texto: `¿Desea eliminar al administrativo ${admin.nombre_completo}?`,
        textoAceptar: ' Eliminar ',
        textoCancelar: ' Cancelar '
      }
    });
    confirmacion.afterClosed().subscribe((confirmado) => {
      if (confirmado !== true) {
        return;
      }
      this.srvAdministrador.eliminar(admin.id!).subscribe({
        complete: () => {
          this.resetearFiltro();
          this.alertar('check', 'Administrativo eliminado', ' Aceptar ');
        },
        error: (error: HttpErrorResponse) => {
          this.alertar('error', this.mensajeError(error, 'No se pudo eliminar el administrativo'), ' Aceptar ');
        },
      });
    });
  }

  esMiFila(admin: AdministradorModel): boolean {
    return String(admin.usuario_id) === String(this.srvAuth.userActualS().id);
  }

  onResetPassw(admin: AdministradorModel) {
    this.dialog.open(FrmResetPassword, {
      width: '50vw',
      maxWidth: '30rem',
      data: { usuarioId: admin.usuario_id, nombre: admin.nombre_completo },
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
  onFilterChange() {
    this.filtro.nombre = this.objFilter().nombre;
    this.filtrarAdministradores();
  }

  ngOnInit(): void {
    this.resetearFiltro();
  }
}
