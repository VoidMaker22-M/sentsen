/**
 * Composant : Modal de confirmation d'action avec champ motif obligatoire
 * Version améliorée avec design SENT SEN
 */

import { useState, FormEvent, ReactNode } from 'react';
import { X, AlertCircle } from 'lucide-react';
import { Button } from './Button';

interface ActionModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: (motif: string, force?: boolean) => void | Promise<void>;
  title: string;
  message: string;
  requireForce?: boolean;
  isLoading?: boolean;
  actionLabel?: string;
  children?: ReactNode;
  variant?: 'danger' | 'warning' | 'info';
}

export function ActionModal({
  isOpen,
  onClose,
  onConfirm,
  title,
  message,
  requireForce = false,
  isLoading = false,
  actionLabel = 'Confirmer',
  children,
  variant = 'danger',
}: ActionModalProps) {
  const [motif, setMotif] = useState('');
  const [force, setForce] = useState(false);
  const [error, setError] = useState<string | null>(null);

  if (!isOpen) return null;

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);

    if (!motif.trim()) {
      setError('Le motif est requis');
      return;
    }

    if (motif.trim().length < 10) {
      setError('Le motif doit contenir au moins 10 caractères');
      return;
    }

    if (motif.trim().length > 500) {
      setError('Le motif ne doit pas dépasser 500 caractères');
      return;
    }

    try {
      await onConfirm(motif.trim(), requireForce ? force : undefined);
      handleClose();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur lors de la confirmation');
    }
  };

  const handleClose = () => {
    setMotif('');
    setForce(false);
    setError(null);
    onClose();
  };

  const variantColors = {
    danger: { bg: 'var(--color-error-light)', color: 'var(--color-error)' },
    warning: { bg: 'var(--color-warning-light)', color: 'var(--color-warning)' },
    info: { bg: 'var(--color-info-light)', color: 'var(--color-info)' },
  };

  return (
    <div
      style={{
        position: 'fixed',
        top: 0,
        left: 0,
        right: 0,
        bottom: 0,
        backgroundColor: 'rgba(0, 0, 0, 0.5)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        zIndex: 1000,
        animation: 'fadeIn var(--transition-base)',
      }}
      onClick={handleClose}
    >
      <div
        style={{
          backgroundColor: 'var(--color-white)',
          borderRadius: 'var(--radius-lg)',
          padding: 'var(--spacing-xl)',
          maxWidth: '500px',
          width: '90%',
          maxHeight: '90vh',
          overflow: 'auto',
          boxShadow: 'var(--shadow-xl)',
          animation: 'slideUp var(--transition-base)',
        }}
        onClick={(e) => e.stopPropagation()}
      >
        {/* Header */}
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            marginBottom: 'var(--spacing-lg)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)' }}>
            <div
              style={{
                padding: 'var(--spacing-sm)',
                borderRadius: 'var(--radius-full)',
                backgroundColor: variantColors[variant].bg,
                color: variantColors[variant].color,
              }}
            >
              <AlertCircle size={20} />
            </div>
            <h2 style={{ margin: 0, fontSize: 'var(--font-size-xl)', fontWeight: '600', color: 'var(--color-gray-900)' }}>
              {title}
            </h2>
          </div>
          <button
            onClick={handleClose}
            disabled={isLoading}
            style={{
              padding: 'var(--spacing-xs)',
              border: 'none',
              backgroundColor: 'transparent',
              cursor: isLoading ? 'not-allowed' : 'pointer',
              color: 'var(--color-gray-500)',
              borderRadius: 'var(--radius-md)',
              transition: 'all var(--transition-base)',
            }}
            onMouseEnter={(e) => {
              if (!isLoading) {
                e.currentTarget.style.backgroundColor = 'var(--color-gray-100)';
                e.currentTarget.style.color = 'var(--color-gray-900)';
              }
            }}
            onMouseLeave={(e) => {
              if (!isLoading) {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--color-gray-500)';
              }
            }}
          >
            <X size={20} />
          </button>
        </div>

        {/* Message */}
        <p style={{ margin: '0 0 var(--spacing-lg) 0', color: 'var(--color-gray-600)', lineHeight: 1.6 }}>
          {message}
        </p>

        <form onSubmit={handleSubmit}>
          {children}

          {requireForce && (
            <div style={{ marginBottom: 'var(--spacing-lg)' }}>
              <label
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  cursor: 'pointer',
                  padding: 'var(--spacing-md)',
                  borderRadius: 'var(--radius-md)',
                  border: '1px solid var(--color-gray-300)',
                  transition: 'all var(--transition-base)',
                }}
                onMouseEnter={(e) => {
                  e.currentTarget.style.borderColor = 'var(--color-primary)';
                  e.currentTarget.style.backgroundColor = 'var(--color-gray-50)';
                }}
                onMouseLeave={(e) => {
                  e.currentTarget.style.borderColor = 'var(--color-gray-300)';
                  e.currentTarget.style.backgroundColor = 'transparent';
                }}
              >
                <input
                  type="checkbox"
                  checked={force}
                  onChange={(e) => setForce(e.target.checked)}
                  style={{ marginRight: 'var(--spacing-sm)', cursor: 'pointer' }}
                  disabled={isLoading}
                />
                <span style={{ fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>
                  Forcer l'action (même si la commande est déjà livrée)
                </span>
              </label>
            </div>
          )}

          {/* Motif */}
          <div style={{ marginBottom: 'var(--spacing-lg)' }}>
            <label style={{ display: 'block', marginBottom: 'var(--spacing-sm)', fontWeight: '600', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-700)' }}>
              Motif <span style={{ color: 'var(--color-error)' }}>*</span>
            </label>
            <textarea
              value={motif}
              onChange={(e) => setMotif(e.target.value)}
              placeholder="Raison de cette action (10-500 caractères)"
              required
              minLength={10}
              maxLength={500}
              rows={4}
              disabled={isLoading}
              style={{
                width: '100%',
                padding: 'var(--spacing-md)',
                border: `1px solid ${error ? 'var(--color-error)' : 'var(--color-gray-300)'}`,
                borderRadius: 'var(--radius-md)',
                fontSize: 'var(--font-size-base)',
                fontFamily: 'inherit',
                resize: 'vertical',
                transition: 'all var(--transition-base)',
                outline: 'none',
              }}
              onFocus={(e) => {
                e.target.style.borderColor = error ? 'var(--color-error)' : 'var(--color-primary)';
                e.target.style.boxShadow = `0 0 0 3px ${error ? 'rgba(239, 68, 68, 0.1)' : 'rgba(225, 25, 45, 0.1)'}`;
              }}
              onBlur={(e) => {
                e.target.style.borderColor = error ? 'var(--color-error)' : 'var(--color-gray-300)';
                e.target.style.boxShadow = 'none';
              }}
            />
            <div style={{ display: 'flex', justifyContent: 'space-between', marginTop: 'var(--spacing-xs)' }}>
              <small style={{ color: 'var(--color-gray-500)', fontSize: 'var(--font-size-xs)' }}>
                {motif.length}/500 caractères (minimum 10)
              </small>
              {error && <small style={{ color: 'var(--color-error)', fontSize: 'var(--font-size-xs)' }}>{error}</small>}
            </div>
          </div>

          {/* Error */}
          {error && !error.includes('caractères') && (
            <div
              style={{
                padding: 'var(--spacing-md)',
                marginBottom: 'var(--spacing-lg)',
                backgroundColor: 'var(--color-error-light)',
                border: '1px solid var(--color-error)',
                borderRadius: 'var(--radius-md)',
                color: 'var(--color-error)',
                fontSize: 'var(--font-size-sm)',
              }}
            >
              {error}
            </div>
          )}

          {/* Actions */}
          <div style={{ display: 'flex', gap: 'var(--spacing-md)', justifyContent: 'flex-end' }}>
            <Button
              type="button"
              variant="secondary"
              onClick={handleClose}
              disabled={isLoading}
            >
              Annuler
            </Button>
            <Button
              type="submit"
              variant={variant}
              disabled={isLoading || !motif.trim() || motif.trim().length < 10}
            >
              {isLoading ? 'Chargement...' : actionLabel}
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
