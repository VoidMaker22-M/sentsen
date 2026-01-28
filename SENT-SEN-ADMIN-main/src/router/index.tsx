/**
 * Configuration React Router
 */

import { createBrowserRouter, Navigate, RouteObject } from 'react-router-dom';
import { RequireAuth } from '@/guards/RequireAuth';
import { Layout } from '@/components/Layout';

import { LoginPage } from '@/pages/LoginPage';
import { DashboardPage } from '@/pages/DashboardPage';
import { UsersPage } from '@/pages/UsersPage';
import { CommandesPage } from '@/pages/CommandesPage';
import { LivraisonsPage } from '@/pages/LivraisonsPage';
import { PaiementsPage } from '@/pages/PaiementsPage';
import { TreasuryPage } from '@/pages/TreasuryPage';
import { EnseignesPage } from '@/pages/EnseignesPage';
import { CataloguePage } from '@/pages/CataloguePage';
import { CommunicationPage } from '@/pages/CommunicationPage';
import { AlertesPage } from '@/pages/AlertesPage';

/**
 * Routes publiques
 */
const publicRoutes: RouteObject[] = [
  {
    path: '/login',
    element: <LoginPage />,
  },
];

/**
 * Routes protégées (admin)
 */
const protectedRoutes: RouteObject[] = [
  {
    element: <RequireAuth />,
    children: [
      {
        element: <Layout />,
        children: [
          {
            path: '/',
            element: <Navigate to="/dashboard" replace />,
          },
          {
            path: '/dashboard',
            element: <DashboardPage />,
          },
          {
            path: '/users',
            element: <UsersPage />,
          },
          {
            path: '/commandes',
            element: <CommandesPage />,
          },
          {
            path: '/livraisons',
            element: <LivraisonsPage />,
          },
          {
            path: '/paiements',
            element: <PaiementsPage />,
          },
          {
            path: '/treasury',
            element: <TreasuryPage />,
          },
          {
            path: '/enseignes',
            element: <EnseignesPage />,
          },
          {
            path: '/catalogue',
            element: <CataloguePage />,
          },
          {
            path: '/produits',
            element: <CataloguePage />,
          },
          {
            path: '/communication',
            element: <CommunicationPage />,
          },
          {
            path: '/alertes',
            element: <AlertesPage />,
          },
        ],
      },
    ],
  },
];

/**
 * Route 404
 */
const notFoundRoute: RouteObject = {
  path: '*',
  element: <Navigate to="/dashboard" replace />,
};

export const router = createBrowserRouter([...publicRoutes, ...protectedRoutes, notFoundRoute]);
