const link = (path: string, label: string) => ({ path, label });

export const NAVIGATION: Record<string, { path: string; label: string }[]> = {
  CLIENT: [link('/pressings', 'Pressings'), link('/mes-commandes', 'Mes commandes')],
  PRESSING: [link('/pressing', 'Tableau de bord'), link('/pressing/commandes', 'Commandes'), link('/pressing/catalogue', 'Catalogue'),
    link('/solde', 'Mon solde'), link('/documents', 'Documents')],
  LIVREUR: [link('/missions', 'Missions'), link('/solde', 'Mon solde'), link('/documents', 'Documents')],
  ADMIN: [link('/admin', 'Tableau de bord'), link('/admin/validations', 'Validations'), link('/admin/utilisateurs', 'Utilisateurs'),
    link('/admin/finances', 'Finances'), link('/admin/reclamations', 'Réclamations'), link('/admin/reglages', 'Réglages et zones')],
};
