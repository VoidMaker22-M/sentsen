/**
 * Page : Communication SENT SEN
 * Gestion du support client + notifications broadcast
 */

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Card } from '@/components/Card';
import { Badge } from '@/components/Badge';
import { Button } from '@/components/Button';
import { SearchInput } from '@/components/SearchInput';
import { Input } from '@/components/Input';
import { Tabs } from '@/components/Tabs';
import { SegmentedControl } from '@/components/SegmentedControl';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import {
  MessageSquare,
  Send,
  User,
  Clock,
  AlertCircle,
  Bell,
  Filter,
  RotateCcw,
  X,
} from 'lucide-react';

interface SupportConversation {
  id: number;
  userId: number;
  userName: string;
  userType: 'CLIENT' | 'ENSEIGNE' | 'LIVREUR';
  subject: string;
  status: 'OUVERT' | 'EN_COURS' | 'RESOLU' | 'FERME';
  priority: 'BASSE' | 'NORMALE' | 'HAUTE';
  lastMessageAt: string;
  unreadCount: number;
  messages?: SupportMessage[];
}

interface SupportMessage {
  id: number;
  conversationId: number;
  senderId: number;
  senderName: string;
  senderRole: 'USER' | 'ADMIN';
  content: string;
  createdAt: string;
}

interface BroadcastNotification {
  id: number;
  title: string;
  message: string;
  targetAudience: 'ALL' | 'CLIENTS' | 'ENSEIGNES' | 'LIVREURS';
  status: 'BROUILLON' | 'ENVOYE';
  sentAt?: string;
  sentBy: string;
  recipientCount?: number;
}

export function CommunicationPage() {
  const [activeTab, setActiveTab] = useState('support');
  const [statusFilter, setStatusFilter] = useState<string>('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedConversation, setSelectedConversation] = useState<SupportConversation | null>(null);
  const [replyMessage, setReplyMessage] = useState('');

  // Broadcast form state
  const [broadcastTitle, setBroadcastTitle] = useState('');
  const [broadcastMessage, setBroadcastMessage] = useState('');
  const [broadcastAudience, setBroadcastAudience] = useState<string>('ALL');

  // ENDPOINT MANQUANT: GET /api/admin/support/conversations
  const { data: conversations, isLoading: conversationsLoading } = useQuery({
    queryKey: ['support-conversations', statusFilter, searchQuery],
    queryFn: async () => {
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        {
          id: 1,
          userId: 101,
          userName: 'Jean Dupont',
          userType: 'CLIENT' as const,
          subject: 'Problème de livraison',
          status: 'OUVERT' as const,
          priority: 'HAUTE' as const,
          lastMessageAt: new Date().toISOString(),
          unreadCount: 2,
        },
        {
          id: 2,
          userId: 201,
          userName: 'Restaurant Le Gourmet',
          userType: 'ENSEIGNE' as const,
          subject: 'Question sur les commissions',
          status: 'EN_COURS' as const,
          priority: 'NORMALE' as const,
          lastMessageAt: new Date(Date.now() - 3600000).toISOString(),
          unreadCount: 0,
        },
        {
          id: 3,
          userId: 301,
          userName: 'Mamadou Diallo',
          userType: 'LIVREUR' as const,
          subject: 'Modification de planning',
          status: 'RESOLU' as const,
          priority: 'BASSE' as const,
          lastMessageAt: new Date(Date.now() - 7200000).toISOString(),
          unreadCount: 0,
        },
      ] as SupportConversation[];
    },
  });

  // ENDPOINT MANQUANT: GET /api/admin/support/conversations/:id/messages
  const { data: conversationMessages } = useQuery({
    queryKey: ['conversation-messages', selectedConversation?.id],
    queryFn: async () => {
      if (!selectedConversation) return [];
      await new Promise((resolve) => setTimeout(resolve, 300));
      return [
        {
          id: 1,
          conversationId: selectedConversation.id,
          senderId: selectedConversation.userId,
          senderName: selectedConversation.userName,
          senderRole: 'USER' as const,
          content: 'Bonjour, j\'ai un problème avec ma commande #12345',
          createdAt: new Date(Date.now() - 7200000).toISOString(),
        },
        {
          id: 2,
          conversationId: selectedConversation.id,
          senderId: 1,
          senderName: 'Admin SENT SEN',
          senderRole: 'ADMIN' as const,
          content: 'Bonjour, je vais vérifier votre commande immédiatement.',
          createdAt: new Date(Date.now() - 3600000).toISOString(),
        },
      ] as SupportMessage[];
    },
    enabled: !!selectedConversation,
  });

  // ENDPOINT MANQUANT: GET /api/admin/notifications/broadcast
  const { data: broadcastHistory } = useQuery({
    queryKey: ['broadcast-history'],
    queryFn: async () => {
      await new Promise((resolve) => setTimeout(resolve, 500));
      return [
        {
          id: 1,
          title: 'Maintenance programmée',
          message: 'Une maintenance est prévue ce soir de 22h à 23h',
          targetAudience: 'ALL' as const,
          status: 'ENVOYE' as const,
          sentAt: new Date(Date.now() - 86400000).toISOString(),
          sentBy: 'Admin',
          recipientCount: 1250,
        },
        {
          id: 2,
          title: 'Nouvelle fonctionnalité',
          message: 'Découvrez le nouveau système de points fidélité',
          targetAudience: 'CLIENTS' as const,
          status: 'ENVOYE' as const,
          sentAt: new Date(Date.now() - 172800000).toISOString(),
          sentBy: 'Admin',
          recipientCount: 850,
        },
      ] as BroadcastNotification[];
    },
  });

  const handleStatusFilterChange = (value: string) => {
    setStatusFilter(value);
  };

  const removeFilter = (key: 'status' | 'search') => {
    if (key === 'status') {
      setStatusFilter('all');
    } else if (key === 'search') {
      setSearchQuery('');
    }
  };

  const resetFilters = () => {
    setStatusFilter('all');
    setSearchQuery('');
  };

  const hasActiveFilters = Boolean(statusFilter !== 'all' || searchQuery);

  const handleSelectConversation = (conversation: SupportConversation) => {
    setSelectedConversation(conversation);
  };

  const handleSendReply = () => {
    // ENDPOINT MANQUANT: POST /api/admin/support/conversations/:id/messages
    console.log('Sending reply:', replyMessage);
    setReplyMessage('');
  };

  const handleSendBroadcast = () => {
    // ENDPOINT MANQUANT: POST /api/admin/notifications/broadcast
    console.log('Sending broadcast:', { broadcastTitle, broadcastMessage, broadcastAudience });
    setBroadcastTitle('');
    setBroadcastMessage('');
    setBroadcastAudience('ALL');
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'OUVERT':
        return 'var(--color-error)';
      case 'EN_COURS':
        return 'var(--color-warning)';
      case 'RESOLU':
        return 'var(--color-success)';
      case 'FERME':
        return 'var(--color-gray-500)';
      default:
        return 'var(--color-gray-500)';
    }
  };

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'HAUTE':
        return 'var(--color-error)';
      case 'NORMALE':
        return 'var(--color-warning)';
      case 'BASSE':
        return 'var(--color-success)';
      default:
        return 'var(--color-gray-500)';
    }
  };

  const getUserTypeLabel = (type: string) => {
    switch (type) {
      case 'CLIENT':
        return 'Client';
      case 'ENSEIGNE':
        return 'Enseigne';
      case 'LIVREUR':
        return 'Livreur';
      default:
        return type;
    }
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return 'À l\'instant';
    if (diffMins < 60) return `Il y a ${diffMins} min`;
    if (diffHours < 24) return `Il y a ${diffHours}h`;
    if (diffDays < 7) return `Il y a ${diffDays}j`;
    return date.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
  };

  const filteredConversations = conversations?.filter((conv) => {
    const matchesStatus = statusFilter === 'all' || conv.status === statusFilter;
    const matchesSearch =
      !searchQuery ||
      conv.userName.toLowerCase().includes(searchQuery.toLowerCase()) ||
      conv.subject.toLowerCase().includes(searchQuery.toLowerCase());
    return matchesStatus && matchesSearch;
  });

  const tabs = [
    {
      id: 'support',
      label: 'Support',
      content: (
        <div>
          {/* Bannière endpoint manquant */}
          <div
            style={{
              backgroundColor: '#FFF3CD',
              border: '1px solid #FFC107',
              borderRadius: 'var(--radius-md)',
              padding: 'var(--spacing-md)',
              marginBottom: 'var(--spacing-lg)',
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--spacing-sm)',
            }}
          >
            <AlertCircle size={20} style={{ color: '#856404' }} />
            <div style={{ fontSize: 'var(--font-size-sm)', color: '#856404' }}>
              <strong>Endpoints manquants:</strong>
              <ul style={{ margin: '0.5rem 0 0 1.5rem', padding: 0 }}>
                <li>GET /api/admin/support/conversations (liste conversations)</li>
                <li>GET /api/admin/support/conversations/:id/messages (détail conversation)</li>
                <li>POST /api/admin/support/conversations/:id/messages (envoyer réponse)</li>
                <li>PATCH /api/admin/support/conversations/:id/status (changer statut)</li>
              </ul>
            </div>
          </div>

          {/* Filtres */}
          <div
            style={{
              backgroundColor: 'var(--color-white)',
              padding: 'var(--spacing-lg)',
              borderRadius: 'var(--radius-lg)',
              border: '1px solid var(--color-gray-200)',
              marginBottom: 'var(--spacing-lg)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-md)' }}>
              <Filter size={18} style={{ color: 'var(--color-gray-600)' }} />
              <span style={{ fontWeight: '600', fontSize: 'var(--font-size-base)' }}>Filtres</span>
              {hasActiveFilters && (
                <Button variant="secondary" size="sm" onClick={resetFilters} style={{ marginLeft: 'auto' }}>
                  <RotateCcw size={14} style={{ marginRight: 'var(--spacing-xs)' }} />
                  Réinitialiser
                </Button>
              )}
            </div>

            {/* Recherche */}
            <div style={{ marginBottom: 'var(--spacing-md)' }}>
              <SearchInput
                value={searchQuery}
                onChange={setSearchQuery}
                placeholder="Rechercher par nom ou sujet..."
                debounceMs={300}
                size="md"
                fullWidth
              />
            </div>

            {/* Statut */}
            <div>
              <div style={{ fontSize: 'var(--font-size-sm)', fontWeight: '600', color: 'var(--color-gray-700)', marginBottom: 'var(--spacing-xs)' }}>
                Statut
              </div>
              <SegmentedControl
                options={[
                  { value: 'all', label: 'Tous' },
                  { value: 'OUVERT', label: 'Ouverts' },
                  { value: 'EN_COURS', label: 'En cours' },
                  { value: 'RESOLU', label: 'Résolus' },
                ]}
                value={statusFilter}
                onChange={handleStatusFilterChange}
              />
            </div>

            {/* Chips */}
            {hasActiveFilters && (
              <div
                style={{
                  display: 'flex',
                  gap: 'var(--spacing-xs)',
                  flexWrap: 'wrap',
                  paddingTop: 'var(--spacing-md)',
                  borderTop: '1px solid var(--color-gray-200)',
                  marginTop: 'var(--spacing-md)',
                }}
              >
                {searchQuery && (
                  <div
                    style={{
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: 'var(--spacing-xs)',
                      padding: 'var(--spacing-xs) var(--spacing-sm)',
                      backgroundColor: 'var(--color-gray-100)',
                      borderRadius: 'var(--radius-sm)',
                      fontSize: 'var(--font-size-sm)',
                      color: 'var(--color-gray-700)',
                    }}
                  >
                    Recherche: "{searchQuery}"
                    <button
                      onClick={() => removeFilter('search')}
                      style={{
                        background: 'none',
                        border: 'none',
                        padding: 0,
                        cursor: 'pointer',
                        display: 'flex',
                        alignItems: 'center',
                        color: 'var(--color-gray-500)',
                      }}
                    >
                      <X size={14} />
                    </button>
                  </div>
                )}
                {statusFilter !== 'all' && (
                  <div
                    style={{
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: 'var(--spacing-xs)',
                      padding: 'var(--spacing-xs) var(--spacing-sm)',
                      backgroundColor: 'var(--color-gray-100)',
                      borderRadius: 'var(--radius-sm)',
                      fontSize: 'var(--font-size-sm)',
                      color: 'var(--color-gray-700)',
                    }}
                  >
                    Statut: {statusFilter}
                    <button
                      onClick={() => removeFilter('status')}
                      style={{
                        background: 'none',
                        border: 'none',
                        padding: 0,
                        cursor: 'pointer',
                        display: 'flex',
                        alignItems: 'center',
                        color: 'var(--color-gray-500)',
                      }}
                    >
                      <X size={14} />
                    </button>
                  </div>
                )}
              </div>
            )}
          </div>

          {/* Layout: Liste conversations + Détail */}
          <div style={{ display: 'grid', gridTemplateColumns: '400px 1fr', gap: 'var(--spacing-lg)' }}>
            {/* Liste conversations */}
            <div>
              <Card>
                <div style={{ padding: 'var(--spacing-md)', borderBottom: '1px solid var(--color-gray-200)' }}>
                  <h3 style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '600' }}>
                    Conversations ({filteredConversations?.length || 0})
                  </h3>
                </div>
                <div style={{ maxHeight: '600px', overflowY: 'auto' }}>
                  {conversationsLoading ? (
                    <div style={{ display: 'flex', justifyContent: 'center', padding: 'var(--spacing-xl)' }}>
                      <LoadingSpinner />
                    </div>
                  ) : filteredConversations && filteredConversations.length > 0 ? (
                    filteredConversations.map((conv) => (
                      <div
                        key={conv.id}
                        onClick={() => handleSelectConversation(conv)}
                        style={{
                          padding: 'var(--spacing-md)',
                          borderBottom: '1px solid var(--color-gray-200)',
                          cursor: 'pointer',
                          backgroundColor: selectedConversation?.id === conv.id ? 'var(--color-gray-50)' : 'transparent',
                          transition: 'background-color var(--transition-base)',
                        }}
                        onMouseEnter={(e) => {
                          if (selectedConversation?.id !== conv.id) {
                            e.currentTarget.style.backgroundColor = 'var(--color-gray-50)';
                          }
                        }}
                        onMouseLeave={(e) => {
                          if (selectedConversation?.id !== conv.id) {
                            e.currentTarget.style.backgroundColor = 'transparent';
                          }
                        }}
                      >
                        <div style={{ display: 'flex', alignItems: 'start', gap: 'var(--spacing-sm)', marginBottom: 'var(--spacing-xs)' }}>
                          <div
                            style={{
                              width: '40px',
                              height: '40px',
                              borderRadius: '50%',
                              backgroundColor: 'var(--color-gray-200)',
                              display: 'flex',
                              alignItems: 'center',
                              justifyContent: 'center',
                              flexShrink: 0,
                            }}
                          >
                            <User size={20} style={{ color: 'var(--color-gray-600)' }} />
                          </div>
                          <div style={{ flex: 1, minWidth: 0 }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: '4px' }}>
                              <span style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>{conv.userName}</span>
                              {conv.unreadCount > 0 && (
                                <span
                                  style={{
                                    backgroundColor: 'var(--color-primary)',
                                    color: 'white',
                                    borderRadius: '10px',
                                    padding: '2px 6px',
                                    fontSize: 'var(--font-size-xs)',
                                    fontWeight: '600',
                                  }}
                                >
                                  {conv.unreadCount}
                                </span>
                              )}
                            </div>
                            <div style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)', marginBottom: '4px' }}>
                              <Badge variant="default">
                                {getUserTypeLabel(conv.userType)}
                              </Badge>
                            </div>
                            <div
                              style={{
                                fontSize: 'var(--font-size-sm)',
                                color: 'var(--color-gray-900)',
                                fontWeight: '500',
                                marginBottom: '4px',
                                whiteSpace: 'nowrap',
                                overflow: 'hidden',
                                textOverflow: 'ellipsis',
                              }}
                            >
                              {conv.subject}
                            </div>
                            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginTop: 'var(--spacing-xs)' }}>
                              <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                <div
                                  style={{
                                    width: '8px',
                                    height: '8px',
                                    borderRadius: '50%',
                                    backgroundColor: getStatusColor(conv.status),
                                  }}
                                />
                                <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)' }}>
                                  {conv.status}
                                </span>
                              </div>
                              <span style={{ color: 'var(--color-gray-400)' }}>•</span>
                              <div
                                style={{
                                  fontSize: 'var(--font-size-xs)',
                                  color: getPriorityColor(conv.priority),
                                  fontWeight: '500',
                                }}
                              >
                                {conv.priority}
                              </div>
                              <span style={{ color: 'var(--color-gray-400)' }}>•</span>
                              <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                                <Clock size={12} style={{ color: 'var(--color-gray-400)' }} />
                                <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-600)' }}>
                                  {formatDate(conv.lastMessageAt)}
                                </span>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    ))
                  ) : (
                    <div
                      style={{
                        padding: 'var(--spacing-xl)',
                        textAlign: 'center',
                        color: 'var(--color-gray-600)',
                      }}
                    >
                      <MessageSquare size={48} style={{ color: 'var(--color-gray-300)', marginBottom: 'var(--spacing-md)' }} />
                      <p style={{ margin: 0 }}>Aucune conversation trouvée</p>
                    </div>
                  )}
                </div>
              </Card>
            </div>

            {/* Détail conversation */}
            <div>
              {selectedConversation ? (
                <Card>
                  <div style={{ padding: 'var(--spacing-md)', borderBottom: '1px solid var(--color-gray-200)' }}>
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--spacing-sm)' }}>
                      <h3 style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '600' }}>
                        {selectedConversation.subject}
                      </h3>
                      <div style={{ display: 'flex', gap: 'var(--spacing-xs)' }}>
                        <Button variant="secondary" size="sm">
                          Marquer résolu
                        </Button>
                        <Button variant="secondary" size="sm">
                          Fermer
                        </Button>
                      </div>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)' }}>
                        <User size={16} />
                        {selectedConversation.userName}
                      </div>
                      <Badge variant="default">{getUserTypeLabel(selectedConversation.userType)}</Badge>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <div
                          style={{
                            width: '8px',
                            height: '8px',
                            borderRadius: '50%',
                            backgroundColor: getStatusColor(selectedConversation.status),
                          }}
                        />
                        {selectedConversation.status}
                      </div>
                    </div>
                  </div>

                  {/* Timeline messages */}
                  <div style={{ padding: 'var(--spacing-lg)', maxHeight: '400px', overflowY: 'auto' }}>
                    {conversationMessages && conversationMessages.length > 0 ? (
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
                        {conversationMessages.map((message) => (
                          <div
                            key={message.id}
                            style={{
                              display: 'flex',
                              gap: 'var(--spacing-md)',
                              alignItems: 'start',
                            }}
                          >
                            <div
                              style={{
                                width: '32px',
                                height: '32px',
                                borderRadius: '50%',
                                backgroundColor: message.senderRole === 'ADMIN' ? 'var(--color-primary)' : 'var(--color-gray-300)',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                flexShrink: 0,
                              }}
                            >
                              <User size={16} style={{ color: 'white' }} />
                            </div>
                            <div style={{ flex: 1 }}>
                              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-xs)', marginBottom: '4px' }}>
                                <span style={{ fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>{message.senderName}</span>
                                <span style={{ fontSize: 'var(--font-size-xs)', color: 'var(--color-gray-500)' }}>
                                  {formatDate(message.createdAt)}
                                </span>
                              </div>
                              <div
                                style={{
                                  backgroundColor: message.senderRole === 'ADMIN' ? 'var(--color-gray-50)' : 'var(--color-white)',
                                  border: '1px solid var(--color-gray-200)',
                                  borderRadius: 'var(--radius-md)',
                                  padding: 'var(--spacing-md)',
                                  fontSize: 'var(--font-size-sm)',
                                  lineHeight: '1.5',
                                }}
                              >
                                {message.content}
                              </div>
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <div style={{ textAlign: 'center', color: 'var(--color-gray-600)', padding: 'var(--spacing-xl)' }}>
                        Aucun message
                      </div>
                    )}
                  </div>

                  {/* Zone de réponse */}
                  <div style={{ padding: 'var(--spacing-lg)', borderTop: '1px solid var(--color-gray-200)' }}>
                    <div style={{ display: 'flex', gap: 'var(--spacing-md)' }}>
                      <Input
                        type="text"
                        value={replyMessage}
                        onChange={(e) => setReplyMessage(e.target.value)}
                        placeholder="Tapez votre réponse..."
                        style={{ flex: 1, marginBottom: '0' }}
                        onKeyDown={(e) => {
                          if (e.key === 'Enter' && replyMessage.trim()) {
                            handleSendReply();
                          }
                        }}
                      />
                      <Button onClick={handleSendReply} disabled={!replyMessage.trim()}>
                        <Send size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                        Envoyer
                      </Button>
                    </div>
                  </div>
                </Card>
              ) : (
                <Card>
                  <div
                    style={{
                      padding: 'var(--spacing-xl)',
                      textAlign: 'center',
                      color: 'var(--color-gray-600)',
                      minHeight: '400px',
                      display: 'flex',
                      flexDirection: 'column',
                      alignItems: 'center',
                      justifyContent: 'center',
                    }}
                  >
                    <MessageSquare size={64} style={{ color: 'var(--color-gray-300)', marginBottom: 'var(--spacing-md)' }} />
                    <p style={{ margin: 0, fontSize: 'var(--font-size-base)' }}>Sélectionnez une conversation pour voir les détails</p>
                  </div>
                </Card>
              )}
            </div>
          </div>
        </div>
      ),
    },
    {
      id: 'notifications',
      label: 'Notifications',
      content: (
        <div>
          {/* Bannière endpoint manquant */}
          <div
            style={{
              backgroundColor: '#FFF3CD',
              border: '1px solid #FFC107',
              borderRadius: 'var(--radius-md)',
              padding: 'var(--spacing-md)',
              marginBottom: 'var(--spacing-lg)',
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--spacing-sm)',
            }}
          >
            <AlertCircle size={20} style={{ color: '#856404' }} />
            <div style={{ fontSize: 'var(--font-size-sm)', color: '#856404' }}>
              <strong>Endpoints manquants:</strong>
              <ul style={{ margin: '0.5rem 0 0 1.5rem', padding: 0 }}>
                <li>POST /api/admin/notifications/broadcast (envoyer notification)</li>
                <li>GET /api/admin/notifications/broadcast (historique notifications)</li>
              </ul>
            </div>
          </div>

          {/* Formulaire d'envoi */}
          <div style={{ marginBottom: 'var(--spacing-lg)' }}>
            <Card>
              <div style={{ padding: 'var(--spacing-lg)' }}>
              <h3 style={{ margin: '0 0 var(--spacing-lg) 0', fontSize: 'var(--font-size-lg)', fontWeight: '600', display: 'flex', alignItems: 'center', gap: 'var(--spacing-sm)' }}>
                <Bell size={20} />
                Nouvelle notification
              </h3>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-md)' }}>
                <Input
                  type="text"
                  value={broadcastTitle}
                  onChange={(e) => setBroadcastTitle(e.target.value)}
                  placeholder="Titre de la notification"
                  label="Titre"
                />

                <div>
                  <label style={{ display: 'block', marginBottom: 'var(--spacing-xs)', fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                    Message
                  </label>
                  <textarea
                    value={broadcastMessage}
                    onChange={(e) => setBroadcastMessage(e.target.value)}
                    placeholder="Contenu de la notification..."
                    rows={4}
                    style={{
                      width: '100%',
                      padding: 'var(--spacing-md)',
                      border: '1px solid var(--color-gray-300)',
                      borderRadius: 'var(--radius-md)',
                      fontSize: 'var(--font-size-base)',
                      fontFamily: 'inherit',
                      resize: 'vertical',
                    }}
                  />
                </div>

                <div>
                  <label style={{ display: 'block', marginBottom: 'var(--spacing-xs)', fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                    Destinataires
                  </label>
                  <SegmentedControl
                    options={[
                      { value: 'ALL', label: 'Tous' },
                      { value: 'CLIENTS', label: 'Clients' },
                      { value: 'ENSEIGNES', label: 'Enseignes' },
                      { value: 'LIVREURS', label: 'Livreurs' },
                    ]}
                    value={broadcastAudience}
                    onChange={setBroadcastAudience}
                  />
                </div>

                <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 'var(--spacing-sm)' }}>
                  <Button variant="secondary" onClick={() => { setBroadcastTitle(''); setBroadcastMessage(''); setBroadcastAudience('ALL'); }}>
                    Annuler
                  </Button>
                  <Button onClick={handleSendBroadcast} disabled={!broadcastTitle.trim() || !broadcastMessage.trim()}>
                    <Send size={16} style={{ marginRight: 'var(--spacing-xs)' }} />
                    Envoyer
                  </Button>
                </div>
              </div>
            </div>
            </Card>
          </div>

          {/* Historique */}
          <Card>
            <div style={{ padding: 'var(--spacing-md)', borderBottom: '1px solid var(--color-gray-200)' }}>
              <h3 style={{ margin: 0, fontSize: 'var(--font-size-lg)', fontWeight: '600' }}>
                Historique des notifications
              </h3>
            </div>
            <div style={{ overflowX: 'auto' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr style={{ borderBottom: '1px solid var(--color-gray-200)', backgroundColor: 'var(--color-gray-50)' }}>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      Titre
                    </th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      Message
                    </th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      Destinataires
                    </th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      Envoyés
                    </th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      Date
                    </th>
                    <th style={{ padding: 'var(--spacing-md)', textAlign: 'left', fontWeight: '600', fontSize: 'var(--font-size-sm)' }}>
                      Par
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {broadcastHistory && broadcastHistory.length > 0 ? (
                    broadcastHistory.map((notif) => (
                      <tr key={notif.id} style={{ borderBottom: '1px solid var(--color-gray-200)' }}>
                        <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)', fontWeight: '500' }}>
                          {notif.title}
                        </td>
                        <td
                          style={{
                            padding: 'var(--spacing-md)',
                            fontSize: 'var(--font-size-sm)',
                            maxWidth: '300px',
                            overflow: 'hidden',
                            textOverflow: 'ellipsis',
                            whiteSpace: 'nowrap',
                          }}
                        >
                          {notif.message}
                        </td>
                        <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                          <Badge variant="default">{notif.targetAudience}</Badge>
                        </td>
                        <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)' }}>
                          {notif.recipientCount?.toLocaleString('fr-FR')}
                        </td>
                        <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                          {notif.sentAt ? formatDate(notif.sentAt) : '-'}
                        </td>
                        <td style={{ padding: 'var(--spacing-md)', fontSize: 'var(--font-size-sm)', color: 'var(--color-gray-600)' }}>
                          {notif.sentBy}
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={6} style={{ padding: 'var(--spacing-xl)', textAlign: 'center', color: 'var(--color-gray-600)' }}>
                        Aucune notification envoyée
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </Card>
        </div>
      ),
    },
  ];

  return (
    <div style={{ padding: 'var(--spacing-lg)' }}>
      <div style={{ marginBottom: 'var(--spacing-lg)' }}>
        <h1 style={{ margin: '0 0 var(--spacing-xs) 0', fontSize: 'var(--font-size-2xl)', fontWeight: '700' }}>
          Communication
        </h1>
        <p style={{ margin: 0, color: 'var(--color-gray-600)', fontSize: 'var(--font-size-sm)' }}>
          Gestion du support client et des notifications broadcast
        </p>
      </div>

      <Tabs tabs={tabs} activeTab={activeTab} onChange={setActiveTab} />
    </div>
  );
}
