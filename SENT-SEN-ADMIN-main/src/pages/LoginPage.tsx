/**
 * Page : Connexion Admin SENT SEN
 */

import { useState, FormEvent } from 'react';
import { useAuth } from '@/hooks/useAuth';
import { ErrorDisplay } from '@/components/ErrorDisplay';
import { Button } from '@/components/Button';
import { Input } from '@/components/Input';
import { Card } from '@/components/Card';
import { LogIn } from 'lucide-react';

export function LoginPage() {
  const { login, isLoading, error } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    await login({ email, password });
  };

  return (
    <div
      style={{
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        minHeight: '100vh',
        backgroundColor: 'var(--color-gray-50)',
        padding: 'var(--spacing-xl)',
      }}
    >
      <div style={{ width: '100%', maxWidth: '420px' }}>
        <div style={{ textAlign: 'center', marginBottom: 'var(--spacing-2xl)' }}>
          <div
            style={{
              width: '64px',
              height: '64px',
              backgroundColor: 'var(--color-primary)',
              borderRadius: 'var(--radius-lg)',
              display: 'inline-flex',
              alignItems: 'center',
              justifyContent: 'center',
              marginBottom: 'var(--spacing-lg)',
              boxShadow: 'var(--shadow-lg)',
            }}
          >
            <span style={{ color: 'var(--color-white)', fontSize: 'var(--font-size-2xl)', fontWeight: 'bold' }}>S</span>
          </div>
          <h1 style={{ margin: 0, fontSize: 'var(--font-size-3xl)', fontWeight: '700', color: 'var(--color-gray-900)' }}>
            SENT SEN
          </h1>
          <p style={{ margin: 'var(--spacing-sm) 0 0 0', color: 'var(--color-gray-600)', fontSize: 'var(--font-size-lg)' }}>
            Administration
          </p>
        </div>

        <Card padding>
          {error && <ErrorDisplay error={error} title="Erreur de connexion" />}

          <form onSubmit={handleSubmit}>
            <Input
              type="email"
              label="Email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
              disabled={isLoading}
              placeholder="admin@example.com"
              fullWidth
            />

            <Input
              type="password"
              label="Mot de passe"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
              disabled={isLoading}
              placeholder="••••••••"
              fullWidth
            />

            <Button
              type="submit"
              variant="primary"
              size="lg"
              fullWidth
              disabled={isLoading}
              style={{ marginTop: 'var(--spacing-md)' }}
            >
              {isLoading ? (
                'Connexion...'
              ) : (
                <>
                  <LogIn size={18} style={{ marginRight: 'var(--spacing-xs)' }} />
                  Se connecter
                </>
              )}
            </Button>
          </form>
        </Card>
      </div>
    </div>
  );
}
