import { Routes } from '@angular/router';
import { authGuard } from './shared/helpers/guards/auth-guard';
import { Roles } from './shared/models/roles';

export const routes: Routes = [
    { path: '', redirectTo: 'home', pathMatch: 'full' },
    {
        path: 'home',
        canActivate: [authGuard], data: { roles: [Roles.Admin, Roles.Medico, Roles.Paciente] },  //Todos los roles
        loadComponent: () => import('./components/home/home')
            .then(m => m.Home)
    },
    {
        path: 'login',
        loadComponent: () => import('./components/login/login')
            .then(m => m.Login)
    },
    {
        path: 'medico',
        canActivate: [authGuard], data: { roles: [Roles.Admin] },  //Solo admin (el backend solo le permite a él crear/editar médicos)
        loadComponent: () => import('./components/medico-component/medico-component')
            .then(m => m.MedicoComponent)
    },
    {
        path: 'paciente',
        canActivate: [authGuard], data: { roles: [Roles.Admin] },  //Solo admin
        loadComponent: () => import('./components/paciente-component/paciente-component')
            .then(m => m.PacienteComponent)
    },

    {
        path: 'admin',
        canActivate: [authGuard], data: { roles: [Roles.Admin] },  //Solo admin
        loadComponent: () => import('./components/admin-component/admin-component')
            .then(m => m.AdminComponent)
    },

    {
        path: 'citas',
        canActivate: [authGuard], data: { roles: [Roles.Admin, Roles.Medico, Roles.Paciente] },  //Todos los roles
        loadComponent: () => import('./components/citas-component/citas-component')
            .then(m => m.CitasComponent)
    },

    {
        path: 'changePassw',
        canActivate: [authGuard], data: { roles: [Roles.Admin, Roles.Medico, Roles.Paciente] },  //Todos los roles
        loadComponent: () => import('./components/forms/frm-cambiar-password/frm-cambiar-password')
            .then(m => m.FrmCambiarPassword)
    },

    {
        path: '403', loadComponent: () => import('./components/error403-component/error403-component')
            .then(m => m.Error403Component)
    },
    {
        path: '**', loadComponent: () => import('./components/error404-component/error404-component')
            .then(m => m.Error404Component)
    },
];
